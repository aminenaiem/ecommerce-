<?php
// src/Controller/PanierController.php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Produit;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

class PanierController extends AbstractController
{
    #[Route('/panier', name: 'app_panier')]
    public function index(SessionInterface $session, EntityManagerInterface $entityManager): Response
    {
        $panier = $session->get('panier', []);
        $panierData = [];
        $total = 0;
        
        foreach ($panier as $id => $quantite) {
            $produit = $entityManager->getRepository(Produit::class)->find($id);
            
            if ($produit) {
                $panierData[] = [
                    'produit' => $produit,
                    'quantite' => $quantite
                ];
                $total += $produit->getPrix() * $quantite;
            }
        }
        
        return $this->render('panier/index.html.twig', [
            'panier' => $panierData,
            'total' => $total
        ]);
    }
    
    #[Route('/panier/ajouter/{id}', name: 'app_panier_ajouter')]
    public function ajouter(int $id, SessionInterface $session, EntityManagerInterface $entityManager): Response
    {
        $produit = $entityManager->getRepository(Produit::class)->find($id);
        
        if (!$produit) {
            $this->addFlash('error', 'Produit non trouvé');
            return $this->redirectToRoute('app_home');
        }
        
        if ($produit->getStock() <= 0) {
            $this->addFlash('error', 'Ce produit est en rupture de stock');
            return $this->redirectToRoute('app_home');
        }
        
        $panier = $session->get('panier', []);
        
        if (isset($panier[$id])) {
            $panier[$id]++;
        } else {
            $panier[$id] = 1;
        }
        
        $session->set('panier', $panier);
        
        $this->addFlash('success', 'Produit ajouté au panier');
        return $this->redirectToRoute('app_panier');
    }
    
    #[Route('/panier/supprimer/{id}', name: 'app_panier_supprimer')]
    public function supprimer(int $id, SessionInterface $session): Response
    {
        $panier = $session->get('panier', []);
        
        if (isset($panier[$id])) {
            unset($panier[$id]);
        }
        
        $session->set('panier', $panier);
        
        $this->addFlash('success', 'Produit supprimé du panier');
        return $this->redirectToRoute('app_panier');
    }
    
    #[Route('/panier/vider', name: 'app_panier_vider')]
    public function vider(SessionInterface $session): Response
    {
        $session->set('panier', []);
        
        $this->addFlash('success', 'Panier vidé');
        return $this->redirectToRoute('app_panier');
    }
    
    #[Route('/panier/modifier/{id}', name: 'app_panier_modifier')]
    public function modifier(int $id, Request $request, SessionInterface $session): Response
    {
        $quantite = $request->request->get('quantite', 1);
        
        if ($quantite < 1) {
            return $this->redirectToRoute('app_panier_supprimer', ['id' => $id]);
        }
        
        $panier = $session->get('panier', []);
        $panier[$id] = $quantite;
        $session->set('panier', $panier);
        
        $this->addFlash('success', 'Quantité modifiée');
        return $this->redirectToRoute('app_panier');
    }
    
    #[Route('/commande/valider', name: 'app_commande_valider')]
    public function validerCommande(
        SessionInterface $session,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');
        
        $panier = $session->get('panier', []);
        
        if (empty($panier)) {
            $this->addFlash('error', 'Votre panier est vide');
            return $this->redirectToRoute('app_panier');
        }
        
        // Création de la commande
        $commande = new Commande();
        $commande->setUtilisateur($this->getUser());
        $commande->setStatut('EN_ATTENTE');
        
        $total = 0;
        
        foreach ($panier as $id => $quantite) {
            $produit = $entityManager->getRepository(Produit::class)->find($id);
            
            if (!$produit) {
                $this->addFlash('error', 'Produit introuvable');
                return $this->redirectToRoute('app_panier');
            }
            
            if ($produit->getStock() < $quantite) {
                $this->addFlash('error', 'Stock insuffisant pour : ' . $produit->getNom());
                return $this->redirectToRoute('app_panier');
            }
            
            $ligneCommande = new LigneCommande();
            $ligneCommande->setProduit($produit);
            $ligneCommande->setQuantite($quantite);
            $ligneCommande->setPrixUnitaire($produit->getPrix());
            
            $commande->addLigneCommande($ligneCommande);
            $total += $produit->getPrix() * $quantite;
            
            // Mise à jour du stock
            $produit->setStock($produit->getStock() - $quantite);
            $entityManager->persist($produit);
        }
        
        $commande->setTotal($total);
        
        $entityManager->persist($commande);
        $entityManager->flush();
        
        // Vider le panier
        $session->set('panier', []);
        
        $this->addFlash('success', 'Commande validée avec succès ! Numéro de commande: ' . $commande->getId());
        return $this->redirectToRoute('app_home');
    }
}