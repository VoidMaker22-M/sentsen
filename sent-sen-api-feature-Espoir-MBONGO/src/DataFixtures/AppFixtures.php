<?php

namespace App\DataFixtures;

use App\Entity\Administrateur;
use App\Entity\Category;
use App\Entity\Client;
use App\Entity\Commande;
use App\Entity\Enseigne;
use App\Entity\LigneCommande;
use App\Entity\Livreur;
use App\Entity\Livraison;
use App\Entity\Panier;
use App\Entity\PanierItem;
use App\Entity\Produit;
use App\Entity\SousCommande;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    public function load(ObjectManager $manager): void
    {
        // 1. Créer les catégories hiérarchiques (principales + secondaires)
        $categories = $this->createCategories($manager);

        // 2. Créer un administrateur
        $this->createAdmin($manager);

        // 3. Créer 10 enseignes avec leurs catégories
        $enseignes = $this->createEnseignes($manager, $categories);

        // 4. Créer des produits pour chaque enseigne
        $this->createProduitsForAllEnseignes($manager, $enseignes, $categories);
        
        // ✅ CRITIQUE : Flush ici pour que les produits soient disponibles via getProduits()
        $manager->flush();

        // 5. Créer des livreurs
        $livreurs = $this->createLivreurs($manager);

        // 6. Créer des clients
        $clients = $this->createClients($manager);

        // 7. Créer des paniers pré-remplis
        $this->createPaniersPreRemplis($manager, $clients, $enseignes);

        // 8. Créer commandes LIVREE + ANNULEE uniquement historique
        $this->createHistoriqueCommandesPourClient($manager, $clients[0], $enseignes, $livreurs);

        // 9. Créer missions LIVREE uniquement pour LIVREURS
        $this->createHistoriqueMissionsPourLivreurs($manager, $livreurs, $enseignes, $clients);

        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['base'];
    }

    private function createCategories(ObjectManager $manager): array
    {
        $categories = [
            'primary' => [],
            'secondary' => []
        ];

        // ========== CATÉGORIES PRINCIPALES ==========

        $fastFood = new Category();
        $fastFood->setName('Fast-food');
        $fastFood->setDescription('Restauration rapide');
        $fastFood->setSlug('fast-food');
        $fastFood->setType('primary');
        $fastFood->setPosition(1);
        $fastFood->setIsActive(true);
        $fastFood->setIconUrl('https://example.com/icons/fastfood.png');
        $manager->persist($fastFood);
        $categories['primary']['fast-food'] = $fastFood;

        $restaurant = new Category();
        $restaurant->setName('Restaurant');
        $restaurant->setDescription('Restaurant traditionnel');
        $restaurant->setSlug('restaurant');
        $restaurant->setType('primary');
        $restaurant->setPosition(2);
        $restaurant->setIsActive(true);
        $restaurant->setIconUrl('https://example.com/icons/restaurant.png');
        $manager->persist($restaurant);
        $categories['primary']['restaurant'] = $restaurant;

        $supermarche = new Category();
        $supermarche->setName('Supermarché');
        $supermarche->setDescription('Commerce de détail');
        $supermarche->setSlug('supermarche');
        $supermarche->setType('primary');
        $supermarche->setPosition(3);
        $supermarche->setIsActive(true);
        $supermarche->setIconUrl('https://example.com/icons/supermarket.png');
        $manager->persist($supermarche);
        $categories['primary']['supermarche'] = $supermarche;

        $boulangerie = new Category();
        $boulangerie->setName('Boulangerie');
        $boulangerie->setDescription('Pains et pâtisseries');
        $boulangerie->setSlug('boulangerie');
        $boulangerie->setType('primary');
        $boulangerie->setPosition(4);
        $boulangerie->setIsActive(true);
        $boulangerie->setIconUrl('https://example.com/icons/bakery.png');
        $manager->persist($boulangerie);
        $categories['primary']['boulangerie'] = $boulangerie;

        $streetFood = new Category();
        $streetFood->setName('Street-Food');
        $streetFood->setDescription('Cuisine de rue');
        $streetFood->setSlug('street-food');
        $streetFood->setType('primary');
        $streetFood->setPosition(5);
        $streetFood->setIsActive(true);
        $streetFood->setIconUrl('https://example.com/icons/streetfood.png');
        $manager->persist($streetFood);
        $categories['primary']['street-food'] = $streetFood;

        // ========== CATÉGORIES SECONDAIRES ==========

        $categories['secondary']['fast-food'] = [
            $this->createSecondaryCategory($manager, 'Burgers', 'burgers', $fastFood, 1),
            $this->createSecondaryCategory($manager, 'Pizzas', 'pizzas', $fastFood, 2),
            $this->createSecondaryCategory($manager, 'Tacos', 'tacos', $fastFood, 3),
            $this->createSecondaryCategory($manager, 'Poulet', 'poulet-fastfood', $fastFood, 4),
            $this->createSecondaryCategory($manager, 'Boissons', 'boissons-fastfood', $fastFood, 5),
        ];

        $categories['secondary']['restaurant'] = [
            $this->createSecondaryCategory($manager, 'Entrées', 'entrees', $restaurant, 1),
            $this->createSecondaryCategory($manager, 'Poulet', 'poulet-restaurant', $restaurant, 2),
            $this->createSecondaryCategory($manager, 'Poisson', 'poisson', $restaurant, 3),
            $this->createSecondaryCategory($manager, 'Viande', 'viande', $restaurant, 4),
            $this->createSecondaryCategory($manager, 'Desserts', 'desserts', $restaurant, 5),
            $this->createSecondaryCategory($manager, 'Boissons', 'boissons-restaurant', $restaurant, 6),
        ];

        $categories['secondary']['supermarche'] = [
            $this->createSecondaryCategory($manager, 'Alimentaire', 'alimentaire', $supermarche, 1),
            $this->createSecondaryCategory($manager, 'Hygiène', 'hygiene', $supermarche, 2),
            $this->createSecondaryCategory($manager, 'Electronique', 'electronique', $supermarche, 3),
            $this->createSecondaryCategory($manager, 'Boissons', 'boissons-supermarche', $supermarche, 4),
        ];

        $categories['secondary']['boulangerie'] = [
            $this->createSecondaryCategory($manager, 'Pain', 'pain', $boulangerie, 1),
            $this->createSecondaryCategory($manager, 'Croissant', 'croissant', $boulangerie, 2),
            $this->createSecondaryCategory($manager, 'Chocolat', 'chocolat', $boulangerie, 3),
            $this->createSecondaryCategory($manager, 'Sucré', 'sucre', $boulangerie, 4),
            $this->createSecondaryCategory($manager, 'Salé', 'sale', $boulangerie, 5),
        ];

        $categories['secondary']['street-food'] = [
            $this->createSecondaryCategory($manager, 'Poulet', 'poulet-street', $streetFood, 1),
            $this->createSecondaryCategory($manager, 'Poisson', 'poisson-street', $streetFood, 2),
            $this->createSecondaryCategory($manager, 'Viande', 'viande-street', $streetFood, 3),
            $this->createSecondaryCategory($manager, 'Spécialité locale', 'specialite-locale', $streetFood, 4),
            $this->createSecondaryCategory($manager, 'Boissons', 'boissons-street', $streetFood, 5),
        ];

        return $categories;
    }

    private function createSecondaryCategory(
        ObjectManager $manager,
        string $name,
        string $slug,
        Category $parent,
        int $position
    ): Category {
        $category = new Category();
        $category->setName($name);
        $category->setSlug($slug);
        $category->setType('secondary');
        $category->setParent($parent);
        $category->setPosition($position);
        $category->setIsActive(true);
        $manager->persist($category);
        return $category;
    }

    private function createAdmin(ObjectManager $manager): Administrateur
    {
        $user = new User();
        $user->setEmail('admin@local.test');
        $user->setTelephone('+221701234567');
        $user->setRoles(['ROLE_ADMIN']);
        $user->setPassword($this->passwordHasher->hashPassword($user, 'admin12345'));

        $admin = new Administrateur();
        $admin->setUser($user);
        $admin->setFullName('Administrateur Système');
        $admin->setLevel(1);

        $manager->persist($user);
        $manager->persist($admin);

        return $admin;
    }

    private function createEnseignes(ObjectManager $manager, array $categories): array
    {
        $enseignesData = [
            ['email' => 'shop1@local.test', 'name' => 'Tacos de Lyon', 'category' => 'fast-food', 'address' => 'Plateau, Dakar', 'lat' => 14.6937, 'lng' => -17.4441],
            ['email' => 'shop2@local.test', 'name' => 'KFC', 'category' => 'fast-food', 'address' => 'Almadies, Dakar', 'lat' => 14.7167, 'lng' => -17.4677],
            ['email' => 'shop3@local.test', 'name' => 'Le Bazoff', 'category' => 'restaurant', 'address' => 'Point E, Dakar', 'lat' => 14.7000, 'lng' => -17.4500],
            ['email' => 'shop4@local.test', 'name' => 'Le Phénix', 'category' => 'restaurant', 'address' => 'Mermoz, Dakar', 'lat' => 14.7200, 'lng' => -17.4600],
            ['email' => 'shop5@local.test', 'name' => 'Auchan', 'category' => 'supermarche', 'address' => 'Sea Plaza, Dakar', 'lat' => 14.7100, 'lng' => -17.4650],
            ['email' => 'shop6@local.test', 'name' => 'Supéco', 'category' => 'supermarche', 'address' => 'Liberté 6, Dakar', 'lat' => 14.6950, 'lng' => -17.4550],
            ['email' => 'shop7@local.test', 'name' => 'Boulangerie Mame Fatou', 'category' => 'boulangerie', 'address' => 'Médina, Dakar', 'lat' => 14.6800, 'lng' => -17.4400],
            ['email' => 'shop8@local.test', 'name' => 'Boulangerie du coin', 'category' => 'boulangerie', 'address' => 'Ouakam, Dakar', 'lat' => 14.7150, 'lng' => -17.4900],
            ['email' => 'shop9@local.test', 'name' => 'Chez Fatoumata', 'category' => 'street-food', 'address' => 'Parcelles Assainies, Dakar', 'lat' => 14.7600, 'lng' => -17.4200],
            ['email' => 'shop10@local.test', 'name' => 'Congolese Food', 'category' => 'street-food', 'address' => 'Grand Yoff, Dakar', 'lat' => 14.7400, 'lng' => -17.4300],
        ];

        $enseignes = [];

        foreach ($enseignesData as $data) {
            $user = new User();
            $user->setEmail($data['email']);
            $user->setTelephone('+2217' . rand(10000000, 99999999));
            $user->setRoles(['ROLE_ENSEIGNE']);
            $user->setPassword($this->passwordHasher->hashPassword($user, 'shop12345'));
            $manager->persist($user);

            $enseigne = new Enseigne();
            $enseigne->setUser($user);
            $enseigne->setTradeName($data['name']);
            $enseigne->setAddress($data['address']);
            $enseigne->setLatitude($data['lat']);
            $enseigne->setLongitude($data['lng']);
            $enseigne->setCategory($categories['primary'][$data['category']]);
            $enseigne->setIsOpen(true);
            $enseigne->setAvgPreparationsMinutes(rand(15, 45));
            $manager->persist($enseigne);

            $enseignes[$data['category']][] = $enseigne;
        }

        return $enseignes;
    }

    private function createProduitsForAllEnseignes(ObjectManager $manager, array $enseignes, array $categories): void
    {
        $produitsParCategorie = [
            'burgers' => [
                ['name' => 'Burger Classic', 'price' => '2500.00', 'desc' => 'Burger classique avec frites'],
                ['name' => 'Cheeseburger', 'price' => '3000.00', 'desc' => 'Burger avec fromage'],
                ['name' => 'Double Burger', 'price' => '4000.00', 'desc' => 'Double steak'],
                ['name' => 'Veggie Burger', 'price' => '2800.00', 'desc' => 'Burger végétarien'],
            ],
            'pizzas' => [
                ['name' => 'Pizza Margherita', 'price' => '3500.00', 'desc' => 'Tomate, mozzarella, basilic'],
                ['name' => 'Pizza 4 Fromages', 'price' => '4500.00', 'desc' => 'Quatre fromages italiens'],
                ['name' => 'Pizza Pepperoni', 'price' => '4000.00', 'desc' => 'Saucisse pepperoni'],
                ['name' => 'Pizza Royale', 'price' => '5000.00', 'desc' => 'Tous les ingrédients'],
            ],
            'tacos' => [
                ['name' => 'Tacos Poulet', 'price' => '2000.00', 'desc' => 'Tacos au poulet'],
                ['name' => 'Tacos Viande', 'price' => '2200.00', 'desc' => 'Tacos à la viande hachée'],
                ['name' => 'Tacos Mixte', 'price' => '2500.00', 'desc' => 'Poulet + viande'],
                ['name' => 'Tacos XXL', 'price' => '3500.00', 'desc' => 'Format géant'],
            ],
            'poulet-fastfood' => [
                ['name' => 'Poulet Frit 2pcs', 'price' => '2000.00', 'desc' => '2 morceaux de poulet'],
                ['name' => 'Poulet Frit 4pcs', 'price' => '3500.00', 'desc' => '4 morceaux de poulet'],
                ['name' => 'Wings 6pcs', 'price' => '2500.00', 'desc' => '6 ailes de poulet'],
                ['name' => 'Bucket Poulet', 'price' => '8000.00', 'desc' => '12 morceaux'],
            ],
            'boissons-fastfood' => [
                ['name' => 'Coca-Cola', 'price' => '500.00', 'desc' => 'Boisson gazeuse 33cl'],
                ['name' => 'Sprite', 'price' => '500.00', 'desc' => 'Limonade 33cl'],
                ['name' => 'Jus d\'orange', 'price' => '800.00', 'desc' => 'Jus frais pressé'],
                ['name' => 'Eau minérale', 'price' => '300.00', 'desc' => 'Eau 50cl'],
            ],
            'entrees' => [
                ['name' => 'Salade César', 'price' => '2500.00', 'desc' => 'Salade romaine, poulet, parmesan'],
                ['name' => 'Soupe du jour', 'price' => '1500.00', 'desc' => 'Soupe maison'],
                ['name' => 'Nems', 'price' => '1800.00', 'desc' => '6 nems croustillants'],
                ['name' => 'Pastels', 'price' => '1200.00', 'desc' => 'Pastels au poisson'],
            ],
            'poulet-restaurant' => [
                ['name' => 'Poulet Yassa', 'price' => '3500.00', 'desc' => 'Poulet mariné aux oignons'],
                ['name' => 'Poulet Rôti', 'price' => '3000.00', 'desc' => 'Poulet entier rôti'],
                ['name' => 'Poulet Mafé', 'price' => '3800.00', 'desc' => 'Poulet sauce arachide'],
                ['name' => 'Brochettes Poulet', 'price' => '2500.00', 'desc' => '4 brochettes'],
            ],
            'poisson' => [
                ['name' => 'Thiéboudienne', 'price' => '4000.00', 'desc' => 'Riz au poisson sénégalais'],
                ['name' => 'Poisson Braisé', 'price' => '3500.00', 'desc' => 'Poisson grillé'],
                ['name' => 'Yassa Poisson', 'price' => '3800.00', 'desc' => 'Poisson mariné'],
                ['name' => 'Caldou', 'price' => '3600.00', 'desc' => 'Ragoût de poisson'],
            ],
            'viande' => [
                ['name' => 'Mafé Viande', 'price' => '4000.00', 'desc' => 'Viande sauce arachide'],
                ['name' => 'Thiébou Yapp', 'price' => '4200.00', 'desc' => 'Riz à la viande'],
                ['name' => 'Brochettes Bœuf', 'price' => '3000.00', 'desc' => '5 brochettes'],
                ['name' => 'Dibi', 'price' => '5000.00', 'desc' => 'Viande grillée'],
            ],
            'desserts' => [
                ['name' => 'Thiakry', 'price' => '1500.00', 'desc' => 'Couscous sucré au yaourt'],
                ['name' => 'Ngalakh', 'price' => '1200.00', 'desc' => 'Dessert au mil'],
                ['name' => 'Tiramisu', 'price' => '2000.00', 'desc' => 'Dessert italien'],
                ['name' => 'Salade de fruits', 'price' => '1800.00', 'desc' => 'Fruits frais de saison'],
            ],
            'boissons-restaurant' => [
                ['name' => 'Bissap', 'price' => '800.00', 'desc' => 'Jus d\'hibiscus'],
                ['name' => 'Gingembre', 'price' => '800.00', 'desc' => 'Jus de gingembre'],
                ['name' => 'Bouye', 'price' => '1000.00', 'desc' => 'Jus de baobab'],
                ['name' => 'Vin rouge', 'price' => '3000.00', 'desc' => 'Verre de vin'],
            ],
            'alimentaire' => [
                ['name' => 'Riz 5kg', 'price' => '2500.00', 'desc' => 'Riz parfumé'],
                ['name' => 'Huile 1L', 'price' => '1200.00', 'desc' => 'Huile de tournesol'],
                ['name' => 'Pâtes 500g', 'price' => '900.00', 'desc' => 'Pâtes spaghetti'],
                ['name' => 'Lait en poudre', 'price' => '3500.00', 'desc' => 'Lait en poudre 400g'],
            ],
            'hygiene' => [
                ['name' => 'Savon', 'price' => '800.00', 'desc' => 'Savon de Marseille'],
                ['name' => 'Shampooing', 'price' => '1800.00', 'desc' => 'Shampooing 400ml'],
                ['name' => 'Dentifrice', 'price' => '1200.00', 'desc' => 'Dentifrice menthe'],
                ['name' => 'Gel douche', 'price' => '2000.00', 'desc' => 'Gel douche 500ml'],
            ],
            'electronique' => [
                ['name' => 'Chargeur USB', 'price' => '3000.00', 'desc' => 'Chargeur universel'],
                ['name' => 'Écouteurs', 'price' => '2500.00', 'desc' => 'Écouteurs filaires'],
                ['name' => 'Câble HDMI', 'price' => '4000.00', 'desc' => 'Câble HDMI 2m'],
                ['name' => 'Adaptateur', 'price' => '1500.00', 'desc' => 'Adaptateur secteur'],
            ],
            'boissons-supermarche' => [
                ['name' => 'Coca-Cola 2L', 'price' => '1200.00', 'desc' => 'Bouteille 2L'],
                ['name' => 'Eau Kirene 1.5L', 'price' => '400.00', 'desc' => 'Eau minérale'],
                ['name' => 'Jus Awa 1L', 'price' => '1500.00', 'desc' => 'Jus de fruits'],
                ['name' => 'Café soluble', 'price' => '3500.00', 'desc' => 'Café instantané 200g'],
            ],
            'pain' => [
                ['name' => 'Baguette', 'price' => '150.00', 'desc' => 'Baguette traditionnelle'],
                ['name' => 'Pain de mie', 'price' => '750.00', 'desc' => 'Pain de mie 8 tranches'],
                ['name' => 'Pain complet', 'price' => '200.00', 'desc' => 'Pain complet'],
                ['name' => 'Pain au lait', 'price' => '300.00', 'desc' => 'Pain au lait x4'],
            ],
            'croissant' => [
                ['name' => 'Croissant', 'price' => '300.00', 'desc' => 'Croissant pur beurre'],
                ['name' => 'Pain au chocolat', 'price' => '350.00', 'desc' => 'Pain au chocolat'],
                ['name' => 'Pain aux raisins', 'price' => '350.00', 'desc' => 'Pain aux raisins'],
                ['name' => 'Chausson aux pommes', 'price' => '400.00', 'desc' => 'Chausson aux pommes'],
            ],
            'chocolat' => [
                ['name' => 'Éclair au chocolat', 'price' => '500.00', 'desc' => 'Éclair fourré'],
                ['name' => 'Brownie', 'price' => '600.00', 'desc' => 'Brownie chocolat'],
                ['name' => 'Cookie chocolat', 'price' => '400.00', 'desc' => 'Cookie pépites'],
                ['name' => 'Muffin chocolat', 'price' => '500.00', 'desc' => 'Muffin moelleux'],
            ],
            'sucre' => [
                ['name' => 'Tarte citron', 'price' => '700.00', 'desc' => 'Tarte au citron meringuée'],
                ['name' => 'Macaron', 'price' => '800.00', 'desc' => 'Macaron x3'],
                ['name' => 'Chouquette', 'price' => '300.00', 'desc' => 'Chouquettes x6'],
                ['name' => 'Paris-Brest', 'price' => '900.00', 'desc' => 'Pâtisserie pralinée'],
            ],
            'sale' => [
                ['name' => 'Sandwich jambon', 'price' => '1200.00', 'desc' => 'Sandwich baguette'],
                ['name' => 'Quiche lorraine', 'price' => '800.00', 'desc' => 'Part de quiche'],
                ['name' => 'Pizza slice', 'price' => '700.00', 'desc' => 'Part de pizza'],
                ['name' => 'Croque-monsieur', 'price' => '1500.00', 'desc' => 'Croque-monsieur'],
            ],
            'poulet-street' => [
                ['name' => 'Poulet Braisé', 'price' => '2000.00', 'desc' => 'Demi-poulet braisé'],
                ['name' => 'Yassa Poulet', 'price' => '1800.00', 'desc' => 'Poulet yassa street'],
                ['name' => 'Poulet DG', 'price' => '2500.00', 'desc' => 'Poulet Directeur Général'],
                ['name' => 'Ailes grillées', 'price' => '1500.00', 'desc' => '6 ailes marinées'],
            ],
            'poisson-street' => [
                ['name' => 'Poisson Braisé', 'price' => '2200.00', 'desc' => 'Poisson grillé entier'],
                ['name' => 'Thiof Yassa', 'price' => '3000.00', 'desc' => 'Thiof sauce oignon'],
                ['name' => 'Soupe de poisson', 'price' => '1800.00', 'desc' => 'Soupe traditionnelle'],
                ['name' => 'Brochettes poisson', 'price' => '1500.00', 'desc' => '4 brochettes'],
            ],
            'viande-street' => [
                ['name' => 'Dibi', 'price' => '2500.00', 'desc' => 'Viande grillée'],
                ['name' => 'Chawarma', 'price' => '1500.00', 'desc' => 'Chawarma viande'],
                ['name' => 'Brochettes', 'price' => '1200.00', 'desc' => '4 brochettes bœuf'],
                ['name' => 'Hamburger', 'price' => '2000.00', 'desc' => 'Burger street-food'],
            ],
            'specialite-locale' => [
                ['name' => 'Fataya', 'price' => '300.00', 'desc' => 'Fataya viande'],
                ['name' => 'Accara', 'price' => '200.00', 'desc' => 'Beignet haricot x4'],
                ['name' => 'Ndambé', 'price' => '800.00', 'desc' => 'Haricots sauce'],
                ['name' => 'Mafé Street', 'price' => '1500.00', 'desc' => 'Mafé rapide'],
            ],
            'boissons-street' => [
                ['name' => 'Bissap frais', 'price' => '500.00', 'desc' => 'Bissap glacé'],
                ['name' => 'Gingembre frais', 'price' => '500.00', 'desc' => 'Gingembre glacé'],
                ['name' => 'Café Touba', 'price' => '300.00', 'desc' => 'Café épicé sénégalais'],
                ['name' => 'Bouye', 'price' => '600.00', 'desc' => 'Jus de pain de singe'],
            ],
        ];

        $enseignesByType = [
            'fast-food' => $enseignes['fast-food'] ?? [],
            'restaurant' => $enseignes['restaurant'] ?? [],
            'supermarche' => $enseignes['supermarche'] ?? [],
            'boulangerie' => $enseignes['boulangerie'] ?? [],
            'street-food' => $enseignes['street-food'] ?? [],
        ];

        foreach ($enseignesByType as $type => $typeEnseignes) {
            $subCategories = $categories['secondary'][$type];
            
            foreach ($typeEnseignes as $enseigne) {
                foreach ($subCategories as $subCategory) {
                    $slug = $subCategory->getSlug();
                    
                    if (isset($produitsParCategorie[$slug])) {
                        foreach ($produitsParCategorie[$slug] as $produitData) {
                            $produit = new Produit();
                            $produit->setName($produitData['name']);
                            $produit->setDescription($produitData['desc']);
                            $produit->setPrice($produitData['price']);
                            $produit->setStock(rand(10, 50));
                            $produit->setImageUrl('https://via.placeholder.com/300x200');
                            $produit->setEnseigne($enseigne);
                            $produit->setCategory($subCategory);
                            $produit->setIsAvailable(true);
                            $manager->persist($produit);
                        }
                    }
                }
            }
        }
    }

    private function createLivreurs(ObjectManager $manager): array
    {
        $livreurs = [];

        for ($i = 1; $i <= 3; $i++) {
            $user = new User();
            $user->setEmail("livreur{$i}@local.test");
            $user->setTelephone('+2217012345' . (70 + $i));
            $user->setRoles(['ROLE_LIVREUR']);
            $user->setPassword($this->passwordHasher->hashPassword($user, 'livreur12345'));
            $manager->persist($user);

            $livreur = new Livreur();
            $livreur->setUser($user);
            $livreur->setFullName("ABDOULAYE DIOUF{$i}");
            $livreur->setVehiculeType($i % 2 === 0 ? 'Moto' : 'Voiture');
            $livreur->setLicenseId('LIC' . str_pad($i, 6, '0', STR_PAD_LEFT));
            $livreur->setIsAvailable(true);
            $manager->persist($livreur);

            $livreurs[] = $livreur;
        }

        return $livreurs;
    }

    private function createClients(ObjectManager $manager): array
    {
        $clients = [];

        for ($i = 1; $i <= 5; $i++) {
            $user = new User();
            $user->setEmail("client{$i}@local.test");
            $user->setTelephone('+2217012345' . (80 + $i));
            $user->setRoles(['ROLE_CLIENT']);
            $user->setPassword($this->passwordHasher->hashPassword($user, 'client12345'));
            $manager->persist($user);

            $client = new Client();
            $client->setUser($user);
            $client->setFullName("Client Test {$i}");
            $client->setLoyaltyPoints(rand(0, 500));
            $manager->persist($client);

            $clients[] = $client;
        }

        return $clients;
    }

    private function createPaniersPreRemplis(ObjectManager $manager, array $clients, array $enseignes): void
    {
        if (!empty($clients)) {
            $client = $clients[0];
            
            $panier = new Panier();
            $panier->setClient($client);
            $panier->setUpdatedAt(new \DateTimeImmutable());
            $manager->persist($panier);

            if (!empty($enseignes['fast-food'])) {
                $enseigne = $enseignes['fast-food'][0];
                $produits = $enseigne->getProduits()->toArray();
                
                if (count($produits) >= 2) {
                    $item1 = new PanierItem();
                    $item1->setPanier($panier);
                    $item1->setProduit($produits[0]);
                    $item1->setQuantity(2);
                    $item1->setUnitPrice($produits[0]->getPrice());
                    $manager->persist($item1);

                    $item2 = new PanierItem();
                    $item2->setPanier($panier);
                    $item2->setProduit($produits[1]);
                    $item2->setQuantity(1);
                    $item2->setUnitPrice($produits[1]->getPrice());
                    $manager->persist($item2);
                }
            }
        }
    }

    private function createHistoriqueCommandesPourClient(
        ObjectManager $manager,
        Client $client,
        array $enseignes,
        array $livreurs
    ): void {
        foreach ($enseignes as $categoryEnseignes) {
            foreach ($categoryEnseignes as $enseigne) {
                $manager->refresh($enseigne);
            }
        }
        
        
        // ========== COMMANDE 1 : LIVREE (hier) ==========
        $commande2 = new Commande();
        $commande2->setClient($client);
        $commande2->setStatut('LIVREE');
        $commande2->setTotalProduits('5000.00');
        $commande2->setTotalLivraison('1000.00');
        $commande2->setTotal('6000.00');
        $commande2->setDeliveryAddress('Plateau, Dakar');
        $commande2->setDeliveryLat(14.6937);
        $commande2->setDeliveryLng(-17.4441);
        $commande2->setQrCode('QR_' . uniqid());
        $commande2->setPinCode(sprintf('%04d', rand(1000, 9999)));
        $commande2->setCreatedAt(new \DateTimeImmutable('-1 day'));
        $commande2->setPaidAt(new \DateTimeImmutable('-23 hours'));
        $manager->persist($commande2);

        if (!empty($enseignes['supermarche'])) {
            $enseigne = $enseignes['supermarche'][0];
            $allProduits = $enseigne->getProduits()->toArray();
            
            $sc = new SousCommande();
            $sc->setCommande($commande2);
            $sc->setEnseigne($enseigne);
            $sc->setStatut('LIVREE');
            $sc->setPrepEtaMinutes(30);
            $sc->setUpdatedAt(new \DateTimeImmutable('-22 hours'));
            $manager->persist($sc);
            
            if (count($allProduits) >= 3) {
                $ligne1 = new LigneCommande();
                $ligne1->setSousCommande($sc);
                $ligne1->setProduit($allProduits[0]);
                $ligne1->setQuantity(2);
                $ligne1->setUnitPrice($allProduits[0]->getPrice());
                $ligne1->setTotalLigne((string)((float)$allProduits[0]->getPrice() * 2));
                $manager->persist($ligne1);
                
                $ligne2 = new LigneCommande();
                $ligne2->setSousCommande($sc);
                $ligne2->setProduit($allProduits[1]);
                $ligne2->setQuantity(2);
                $ligne2->setUnitPrice($allProduits[1]->getPrice());
                $ligne2->setTotalLigne((string)((float)$allProduits[1]->getPrice() * 2));
                $manager->persist($ligne2);
                
                $ligne3 = new LigneCommande();
                $ligne3->setSousCommande($sc);
                $ligne3->setProduit($allProduits[2]);
                $ligne3->setQuantity(2);
                $ligne3->setUnitPrice($allProduits[2]->getPrice());
                $ligne3->setTotalLigne((string)((float)$allProduits[2]->getPrice() * 2));
                $manager->persist($ligne3);
            }
            
            $livraison = new Livraison();
            $livraison->setSousCommande($sc);
            $livraison->setLivreur($livreurs[0]);
            $livraison->setStatut('LIVREE');
            $livraison->setPickupAt(new \DateTimeImmutable('-23 hours'));
            $livraison->setDeliveredAt(new \DateTimeImmutable('-22 hours'));
            $manager->persist($livraison);
        }

        // ========== COMMANDE 3 : LIVREE (il y a 3 jours) ==========
        $commande3 = new Commande();
        $commande3->setClient($client);
        $commande3->setStatut('LIVREE');
        $commande3->setTotalProduits('3500.00');
        $commande3->setTotalLivraison('1000.00');
        $commande3->setTotal('4500.00');
        $commande3->setDeliveryAddress('Plateau, Dakar');
        $commande3->setDeliveryLat(14.6937);
        $commande3->setDeliveryLng(-17.4441);
        $commande3->setQrCode('QR_' . uniqid());
        $commande3->setPinCode(sprintf('%04d', rand(1000, 9999)));
        $commande3->setCreatedAt(new \DateTimeImmutable('-3 days'));
        $commande3->setPaidAt(new \DateTimeImmutable('-3 days +1 hour'));
        $manager->persist($commande3);

        if (!empty($enseignes['boulangerie'])) {
            $enseigne = $enseignes['boulangerie'][0];
            $allProduits = $enseigne->getProduits()->toArray();
            
            $sc = new SousCommande();
            $sc->setCommande($commande3);
            $sc->setEnseigne($enseigne);
            $sc->setStatut('LIVREE');
            $sc->setPrepEtaMinutes(15);
            $sc->setUpdatedAt(new \DateTimeImmutable('-3 days +2 hours'));
            $manager->persist($sc);
            
            if (count($allProduits) >= 2) {
                $ligne1 = new LigneCommande();
                $ligne1->setSousCommande($sc);
                $ligne1->setProduit($allProduits[0]);
                $ligne1->setQuantity(1);
                $ligne1->setUnitPrice($allProduits[0]->getPrice());
                $ligne1->setTotalLigne($allProduits[0]->getPrice());
                $manager->persist($ligne1);
                
                $ligne2 = new LigneCommande();
                $ligne2->setSousCommande($sc);
                $ligne2->setProduit($allProduits[1]);
                $ligne2->setQuantity(1);
                $ligne2->setUnitPrice($allProduits[1]->getPrice());
                $ligne2->setTotalLigne($allProduits[1]->getPrice());
                $manager->persist($ligne2);
            }
            
            $livraison = new Livraison();
            $livraison->setSousCommande($sc);
            $livraison->setLivreur($livreurs[1]);
            $livraison->setStatut('LIVREE');
            $livraison->setPickupAt(new \DateTimeImmutable('-3 days +1 hour'));
            $livraison->setDeliveredAt(new \DateTimeImmutable('-3 days +2 hours'));
            $manager->persist($livraison);
        }

        // ========== COMMANDE 4 : ANNULEE ==========
        $commande4 = new Commande();
        $commande4->setClient($client);
        $commande4->setStatut('ANNULEE');
        $commande4->setTotalProduits('2500.00');
        $commande4->setTotalLivraison('1000.00');
        $commande4->setTotal('3500.00');
        $commande4->setDeliveryAddress('Plateau, Dakar');
        $commande4->setDeliveryLat(14.6937);
        $commande4->setDeliveryLng(-17.4441);
        $commande4->setQrCode('QR_' . uniqid());
        $commande4->setPinCode(sprintf('%04d', rand(1000, 9999)));
        $commande4->setCreatedAt(new \DateTimeImmutable('-2 hours'));
        $commande4->setCanceledAt(new \DateTimeImmutable('-1 hour'));
        $manager->persist($commande4);

        if (!empty($enseignes['street-food'])) {
            $enseigne = $enseignes['street-food'][0];
            $allProduits = $enseigne->getProduits()->toArray();
            
            $sc = new SousCommande();
            $sc->setCommande($commande4);
            $sc->setEnseigne($enseigne);
            $sc->setStatut('ANNULEE');
            $sc->setPrepEtaMinutes(0);
            $sc->setUpdatedAt(new \DateTimeImmutable('-1 hour'));
            $manager->persist($sc);
            
            if (count($allProduits) >= 1) {
                $ligne1 = new LigneCommande();
                $ligne1->setSousCommande($sc);
                $ligne1->setProduit($allProduits[0]);
                $ligne1->setQuantity(1);
                $ligne1->setUnitPrice($allProduits[0]->getPrice());
                $ligne1->setTotalLigne($allProduits[0]->getPrice());
                $manager->persist($ligne1);
            }
        }
    }

     /**
     * - 4 missions LIVREE (1 enseigne chacune, TOUTES LIVREE)
     */
    private function createHistoriqueMissionsPourLivreurs(
        ObjectManager $manager,
        array $livreurs,
        array $enseignes,
        array $clients
    ): void {
        foreach ($enseignes as $categoryEnseignes) {
            foreach ($categoryEnseignes as $enseigne) {
                $manager->refresh($enseigne);
            }
        }
        
        // Livreurs
        $livreur1 = $livreurs[0]; // SANS mission active
        $livreur2 = $livreurs[1]; // AVEC mission active

        // ========== 4 MISSIONS LIVREE (1 enseigne chacune) ✅ ==========
        $timestamps = ['-2 hours', '-5 hours', '-1 day', '-2 days'];
        $categories = ['boulangerie', 'supermarche', 'street-food', 'restaurant'];
    
        foreach ($timestamps as $index => $time) {
            $enseigneCategory = $categories[$index];
            $enseigne = $enseignes[$enseigneCategory][0];
            $client = $clients[$index] ?? $clients[0];
            $allProduits = $enseigne->getProduits()->toArray();
            
            $livreur = $index % 2 === 0 ? $livreur1 : $livreur2;
        
            $commande = new Commande();
            $commande->setClient($client);
            $commande->setStatut('LIVREE');
            $commande->setTotalProduits('4000.00');
            $commande->setTotalLivraison('1000.00');
            $commande->setTotal('5000.00');
            $commande->setDeliveryAddress('Dakar');
            $commande->setDeliveryLat(14.6937);
            $commande->setDeliveryLng(-17.4441);
            $commande->setQrCode('QR_' . uniqid());
            $commande->setPinCode(sprintf('%04d', rand(1000, 9999)));
            $commande->setCreatedAt(new \DateTimeImmutable($time));
            $commande->setPaidAt(new \DateTimeImmutable($time . ' +5 minutes'));
            $manager->persist($commande);
        
            $sc = new SousCommande();
            $sc->setCommande($commande);
            $sc->setEnseigne($enseigne);
            $sc->setStatut('LIVREE');  // ✅
            $sc->setPrepEtaMinutes(20);
            $sc->setUpdatedAt(new \DateTimeImmutable($time . ' +40 minutes'));
            $manager->persist($sc);
        
            if (count($allProduits) >= 2) {
                $ligne1 = new LigneCommande();
                $ligne1->setSousCommande($sc);
                $ligne1->setProduit($allProduits[0]);
                $ligne1->setQuantity(1);
                $ligne1->setUnitPrice($allProduits[0]->getPrice());
                $ligne1->setTotalLigne($allProduits[0]->getPrice());
                $manager->persist($ligne1);
            
                $ligne2 = new LigneCommande();
                $ligne2->setSousCommande($sc);
                $ligne2->setProduit($allProduits[1]);
                $ligne2->setQuantity(1);
                $ligne2->setUnitPrice($allProduits[1]->getPrice());
                $ligne2->setTotalLigne($allProduits[1]->getPrice());
                $manager->persist($ligne2);
            }
        
            $livraison = new Livraison();
            $livraison->setSousCommande($sc);
            $livraison->setLivreur($livreur);
            $livraison->setStatut('LIVREE');
            $livraison->setPickupAt(new \DateTimeImmutable($time . ' +30 minutes'));
            $livraison->setDeliveredAt(new \DateTimeImmutable($time . ' +40 minutes'));
            $manager->persist($livraison);
        }
    }
}