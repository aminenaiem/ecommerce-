<?php
// src/Controller/HomeController.php

namespace App\Controller;

use App\Entity\Produit;
use App\Repository\ProduitRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(Request $request, ProduitRepository $produitRepository): Response
    {
        $q = $request->query->get('q', '');

        if (is_string($q) && trim($q) !== '') {
            $produits = $produitRepository->search(trim($q));
        } else {
            $produits = $produitRepository->findAll();
        }

        return $this->render('home/index.html.twig', [
            'produits' => $produits,
            'q' => $q,
        ]);
    }
}