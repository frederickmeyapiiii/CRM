<?php

namespace App\Controller;

use App\Entity\Interaction;
use App\Form\InteractionType;
use App\Repository\InteractionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/interaction')]
final class InteractionController extends AbstractController
{
    #[Route(name: 'app_interaction_index', methods: ['GET'])]
    public function index(InteractionRepository $interactionRepository): Response
    {
        return $this->render('interaction/index.html.twig', [
            'interactions' => $interactionRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_interaction_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $interaction = new Interaction();
        $form = $this->createForm(InteractionType::class, $interaction);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($interaction);
            $entityManager->flush();

            return $this->redirectToRoute('app_interaction_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('interaction/new.html.twig', [
            'interaction' => $interaction,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_interaction_show', methods: ['GET'])]
    public function show(Interaction $interaction): Response
    {
        return $this->render('interaction/show.html.twig', [
            'interaction' => $interaction,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_interaction_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Interaction $interaction, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(InteractionType::class, $interaction);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_interaction_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('interaction/edit.html.twig', [
            'interaction' => $interaction,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_interaction_delete', methods: ['POST'])]
    public function delete(Request $request, Interaction $interaction, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$interaction->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($interaction);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_interaction_index', [], Response::HTTP_SEE_OTHER);
    }
}
