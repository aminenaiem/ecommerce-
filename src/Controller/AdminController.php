<?php
// src/Controller/AdminController.php - VERSION COMPLÈTE

namespace App\Controller;

use App\Entity\Produit;
use App\Entity\Commande;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
class AdminController extends AbstractController
{
    private $entityManager;
    
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }
    
    // ⭐⭐⭐ ROUTE DASHBOARD - TRÈS IMPORTANTE ⭐⭐⭐
    #[Route('/', name: 'admin_dashboard')]
    public function dashboard(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Récupérer des statistiques
        $produits = $this->entityManager->getRepository(Produit::class)->findAll();
        $commandes = $this->entityManager->getRepository(Commande::class)->findAll();
        $utilisateurs = $this->entityManager->getRepository(Utilisateur::class)->findAll();
        
        return $this->render('admin/dashboard.html.twig', [
            'nombre_produits' => count($produits),
            'nombre_commandes' => count($commandes),
            'nombre_utilisateurs' => count($utilisateurs),
        ]);
    }
    
    #[Route('/produits', name: 'admin_produits')]
    public function produits(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $produits = $this->entityManager->getRepository(Produit::class)->findAll();
        
        return $this->render('admin/produits/index.html.twig', [
            'produits' => $produits,
        ]);
    }
    
    #[Route('/produits/nouveau', name: 'admin_produit_nouveau')]
    public function nouveauProduit(
        Request $request, 
        SluggerInterface $slugger
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        if ($request->isMethod('POST')) {
            $produit = new Produit();
            $produit->setNom($request->request->get('nom'));
            $produit->setDescription($request->request->get('description'));
            $produit->setPrix((float) $request->request->get('prix'));
            $produit->setStock((int) $request->request->get('stock'));
            
            // Gestion de l'upload de l'image
            $imageFile = $request->files->get('image');
            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();
                
                try {
                    $imageFile->move(
                        $this->getParameter('produits_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors du téléchargement de l\'image.');
                    return $this->redirectToRoute('admin_produit_nouveau');
                }
                
                $produit->setImage($newFilename);
            }
            
            $this->entityManager->persist($produit);
            $this->entityManager->flush();
            
            $this->addFlash('success', 'Produit créé avec succès');
            return $this->redirectToRoute('admin_produits');
        }
        
        return $this->render('admin/produits/nouveau.html.twig');
    }
    
    #[Route('/produits/editer/{id}', name: 'admin_produit_editer')]
    public function editerProduit(
        Request $request, 
        Produit $produit, 
        SluggerInterface $slugger
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        if ($request->isMethod('POST')) {
            $produit->setNom($request->request->get('nom'));
            $produit->setDescription($request->request->get('description'));
            $produit->setPrix((float) $request->request->get('prix'));
            $produit->setStock((int) $request->request->get('stock'));
            
            // Gestion de la suppression de l'image
            $removeImage = $request->request->get('remove_image');
            if ($removeImage && $produit->getImage()) {
                $oldImagePath = $this->getParameter('produits_directory').'/'.$produit->getImage();
                if (file_exists($oldImagePath)) {
                    unlink($oldImagePath);
                }
                $produit->setImage(null);
            }
            
            // Gestion de l'upload d'une nouvelle image
            $imageFile = $request->files->get('image');
            if ($imageFile) {
                // Supprimer l'ancienne image si elle existe
                if ($produit->getImage()) {
                    $oldImagePath = $this->getParameter('produits_directory').'/'.$produit->getImage();
                    if (file_exists($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
                
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();
                
                try {
                    $imageFile->move(
                        $this->getParameter('produits_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors du téléchargement de l\'image.');
                    return $this->redirectToRoute('admin_produit_editer', ['id' => $produit->getId()]);
                }
                
                $produit->setImage($newFilename);
            }
            
            $this->entityManager->flush();
            
            $this->addFlash('success', 'Produit modifié avec succès');
            return $this->redirectToRoute('admin_produits');
        }
        
        return $this->render('admin/produits/editer.html.twig', [
            'produit' => $produit,
        ]);
    }
    
    #[Route('/produits/supprimer/{id}', name: 'admin_produit_supprimer')]
    public function supprimerProduit(Produit $produit): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        // Supprimer l'image associée si elle existe
        if ($produit->getImage()) {
            $imagePath = $this->getParameter('produits_directory').'/'.$produit->getImage();
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }
        
        $this->entityManager->remove($produit);
        $this->entityManager->flush();
        
        $this->addFlash('success', 'Produit supprimé avec succès');
        return $this->redirectToRoute('admin_produits');
    }
    
    #[Route('/commandes', name: 'admin_commandes')]
    public function commandes(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $commandes = $this->entityManager->getRepository(Commande::class)->findAll();
        
        return $this->render('admin/commandes/index.html.twig', [
            'commandes' => $commandes,
        ]);
    }
    
    #[Route('/commande/{id}', name: 'admin_commande_voir')]
    public function voirCommande(Commande $commande): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        return $this->render('admin/commandes/voir.html.twig', [
            'commande' => $commande,
        ]);
    }
    
    #[Route('/commande/{id}/changer-statut', name: 'admin_commande_statut')]
    public function changerStatut(Request $request, Commande $commande): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        if ($request->isMethod('POST')) {
            $statut = $request->request->get('statut');
            if (in_array($statut, ['EN_ATTENTE', 'CONFIRMEE', 'EXPEDIEE', 'ANNULEE'])) {
                $commande->setStatut($statut);
                $this->entityManager->flush();
                
                $this->addFlash('success', 'Statut modifié avec succès');
            } else {
                $this->addFlash('error', 'Statut invalide');
            }
        }
        
        return $this->redirectToRoute('admin_commande_voir', ['id' => $commande->getId()]);
    }
}