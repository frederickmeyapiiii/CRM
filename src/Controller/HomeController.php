<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\Note;
use App\Entity\Task;
use App\Repository\ClientRepository;
use App\Repository\CompanyRepository;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        Request $request,
        ClientRepository $clientRepository,
        CompanyRepository $companyRepository,
        TaskRepository $taskRepository
    ): Response {
        $search = trim((string) $request->query->get('q', ''));
        $department = trim((string) $request->query->get('department', ''));
        $city = trim((string) $request->query->get('city', ''));
        $selectedClientId = $request->query->getInt('client', 0);

        $qb = $clientRepository->createQueryBuilder('c')
            ->leftJoin('c.company', 'comp')
            ->addSelect('comp')
            ->orderBy('c.lastName', 'ASC')
            ->addOrderBy('c.firstName', 'ASC');

        if ($search !== '') {
            $qb->andWhere('c.firstName LIKE :q OR c.lastName LIKE :q OR comp.name LIKE :q')
                ->setParameter('q', '%' . $search . '%');
        }

        if ($department !== '') {
            $qb->andWhere('comp.department = :department')
                ->setParameter('department', $department);
        }

        if ($city !== '') {
            $qb->andWhere('comp.city = :city')
                ->setParameter('city', $city);
        }

        $clients = $qb->getQuery()->getResult();

        $companies = $companyRepository->findAll();
        $departments = [];
        $cities = [];
        foreach ($companies as $company) {
            if ($company->getDepartment()) {
                $departments[$company->getDepartment()] = $company->getDepartment();
            }
            if ($company->getCity()) {
                $cities[$company->getCity()] = $company->getCity();
            }
        }
        sort($departments);
        sort($cities);

        $selectedClient = $selectedClientId > 0 ? $clientRepository->find($selectedClientId) : null;
        $pendingTasks = $taskRepository->findBy(['isDone' => false], ['dueDate' => 'ASC', 'id' => 'ASC']);

        $clientNotes = [];
        $latestNote = null;
        $olderNotes = [];

        if ($selectedClient) {
            $clientNotes = $selectedClient->getNotes()->toArray();
            usort($clientNotes, static fn(Note $a, Note $b): int => $b->getId() <=> $a->getId());
            if (!empty($clientNotes)) {
                $latestNote = $clientNotes[0];
                $olderNotes = array_slice($clientNotes, 1);
            }
        }

        return $this->render('home/index.html.twig', [
            'clients' => $clients,
            'all_clients' => $clientRepository->findBy([], ['lastName' => 'ASC', 'firstName' => 'ASC']),
            'selected_client' => $selectedClient,
            'pending_tasks' => $pendingTasks,
            'latest_note' => $latestNote,
            'older_notes' => $olderNotes,
            'departments' => $departments,
            'cities' => $cities,
            'filters' => [
                'q' => $search,
                'department' => $department,
                'city' => $city,
            ],
        ]);
    }

    #[Route('/task/new', name: 'app_task_new', methods: ['POST'])]
    public function newTask(
        Request $request,
        ClientRepository $clientRepository,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('task_new', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $title = trim((string) $request->request->get('title', ''));
        $dueDateRaw = (string) $request->request->get('due_date', '');
        $clientId = $request->request->getInt('client_id', 0);
        $redirectClientId = $request->request->getInt('redirect_client_id', 0);

        $redirectParams = $redirectClientId > 0 ? ['client' => $redirectClientId] : [];

        if ($title === '' || mb_strlen($title) > 1000) {
            $this->addFlash('danger', 'La tâche est obligatoire et ne doit pas dépasser 1000 caractères.');
            return $this->redirectToRoute('app_home', $redirectParams);
        }

        $dueDate = \DateTime::createFromFormat('Y-m-d', $dueDateRaw);
        if (!$dueDate) {
            $this->addFlash('danger', 'Veuillez choisir une date valide.');
            return $this->redirectToRoute('app_home', $redirectParams);
        }

        $client = $clientId > 0 ? $clientRepository->find($clientId) : null;
        if (!$client) {
            $this->addFlash('danger', 'Veuillez sélectionner un client valide.');
            return $this->redirectToRoute('app_home', $redirectParams);
        }

        $task = new Task();
        $task->setTitle($title);
        $task->setDueDate($dueDate);
        $task->setIsDone(false);
        $task->setClient($client);

        $entityManager->persist($task);
        $entityManager->flush();

        $this->addFlash('success', 'Tâche ajoutée.');
        return $this->redirectToRoute('app_home', $redirectParams);
    }

    #[Route('/task/{id}/toggle', name: 'app_task_toggle', methods: ['POST'])]
    public function toggleTask(
        Task $task,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('task_toggle_' . $task->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $task->setIsDone(!$task->isDone());
        $entityManager->flush();

        $redirectClientId = $request->request->getInt('redirect_client_id', 0);
        return $this->redirectToRoute('app_home', $redirectClientId > 0 ? ['client' => $redirectClientId] : []);
    }

    #[Route('/client/{id}/note/new', name: 'app_client_note_new', methods: ['POST'])]
    public function newNote(
        Client $client,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isCsrfTokenValid('note_new_' . $client->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $content = trim((string) $request->request->get('content', ''));
        if ($content === '' || mb_strlen($content) > 5000) {
            $this->addFlash('danger', 'La note est obligatoire et ne doit pas dépasser 5000 caractères.');
            return $this->redirectToRoute('app_home', ['client' => $client->getId()]);
        }

        $note = new Note();
        $note->setContent($content);
        $note->setCreatedAt(new \DateTimeImmutable());
        $note->setClient($client);

        $entityManager->persist($note);
        $entityManager->flush();

        $this->addFlash('success', 'Note enregistrée.');
        return $this->redirectToRoute('app_home', ['client' => $client->getId()]);
    }
}