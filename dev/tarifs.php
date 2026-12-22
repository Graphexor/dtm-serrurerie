<?php
// Grille tarifaire de l'artisan (prix « à partir de », en euros). Relancer dev/build-pages.php après modification.
return [
    'deplacement' => 29,
    'horaire'     => 69,
    'groupes' => [
        [
            'titre' => 'Fournitures avec pose',
            'note'  => 'Tarifs comprenant la fourniture et la pose du matériel.',
            'rubriques' => [
                'Serrures' => [
                    'Serrure à larder standard' => 30,
                    'Serrure encastrée monopoint' => 150,
                    'Serrure en applique monopoint' => 250,
                    'Serrure encastrée multipoints' => 300,
                    'Serrure en applique multipoints' => 400,
                    'Serrure carénée multipoints A2P*' => 1200,
                    'Serrure carénée multipoints A2P**' => 1500,
                ],
                'Cylindres' => [
                    'Cylindre européen standard' => 50,
                    'Cylindre européen débrayable' => 120,
                    'Cylindre européen sécurisé A2P*' => 300,
                    'Cylindre européen sécurisé A2P**' => 600,
                ],
                'Verrous' => [
                    'Verrou à bouton standard' => 40,
                    'Verrou à double entrée bouton/cylindre' => 80,
                    'Verrou à double entrée cylindre/cylindre' => 120,
                    'Verrou de sécurité à cylindre européen' => 250,
                ],
            ],
        ],
        [
            'titre' => 'Prestations',
            'note'  => 'Tarifs applicables en dépannage ou installation, correspondant à la main d\'œuvre hors fournitures.',
            'rubriques' => [
                'Serrure' => [
                    'Extraction de clé cassée' => 49,
                    'Ouverture de porte claquée' => 69,
                    'Ouverture de porte avec serrure standard' => 99,
                    'Ouverture de porte technique avec serrure spécialisée' => 149,
                    'Installation de serrure monopoint, cylindre ou verrou' => 49,
                    'Installation de serrure multipoints' => 99,
                    'Installation de serrure connectée' => 99,
                    'Installation de serrure carénée' => 199,
                ],
                'Porte' => [
                    'Pose de barre de pivot ou cornières anti-pince' => 99,
                    'Réparations, réglages ou ajustements de porte' => 99,
                    'Installation de porte intérieure' => 99,
                    'Installation de bloc-porte palière ou blindée' => 199,
                    'Blindage de porte' => 399,
                ],
                'Vitrage' => [
                    'Pose de films de sécurité ou joints d\'isolation, étanchéité' => 89,
                    'Remplacement de vitre simple ou fissurée' => 99,
                ],
                'Fenêtre' => [
                    'Ouverture de fenêtre bloquée' => 89,
                    'Installation de serrure ou verrou pour fenêtre' => 99,
                    'Renforcement de sécurité (barre anti-effraction)' => 119,
                    'Installation de fenêtre (PVC, bois, alu)' => 249,
                ],
                'Volet roulant' => [
                    'Déblocage ou réparation de volet roulant' => 119,
                    'Motorisation de volet roulant manuel' => 199,
                    'Installation de volet roulant tout type' => 399,
                ],
                'Rideau métallique' => [
                    'Déblocage ou réparation de rideau métallique' => 299,
                    'Installation de rideau métallique motorisé' => 599,
                ],
                'Appareils' => [
                    'Maintenance, réglages ou programmation d\'appareil' => 89,
                    'Installation de caméra, alarme ou digicode' => 149,
                ],
            ],
        ],
    ],
];
