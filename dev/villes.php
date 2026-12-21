<?php
/*
 * Contenu des pages "Serrurier + ville".
 * Chaque page a un texte réellement différent (Google pénalise les pages copiées-collées).
 * Pour ajouter une ville : copier un bloc, adapter le texte, puis relancer :
 *     php -c dev/php.ini dev/build-pages.php
 */
return [

'saint-denis' => [
    'nom' => 'Saint-Denis', 'cp' => '93200', 'dep' => 'Seine-Saint-Denis',
    'accroche' => "Juste à côté d'Aubervilliers, nous intervenons rapidement de la Plaine au centre-ville pour une porte claquée, une serrure bloquée ou une vitrine cassée.",
    'texte' => [
        "Saint-Denis mêle immeubles anciens du centre, grands ensembles et programmes neufs autour de Pleyel et de la Plaine. Chaque porte demande la bonne méthode : ouverture fine d'une porte palière claquée, remplacement d'un cylindre européen après une perte de clés, ou pose d'une serrure multipoints dans un logement neuf.",
        "Commerçants du centre-ville et des abords de la basilique, bureaux de la Plaine : nous sécurisons aussi les locaux professionnels, qu'il s'agisse d'une vitrine cassée, d'une serrure de local ou d'un ferme-porte de hall qui claque.",
    ],
    'secteurs' => ['Centre-ville – Basilique', 'La Plaine – Stade de France', 'Pleyel', 'Franc-Moisin', 'Floréal', 'La Courtille', 'Delaunay-Belleville', 'Cosmonautes'],
    'faq' => [
        ["Intervenez-vous près du Stade de France les jours d'événement ?", "Oui. Ces jours-là, la circulation est plus dense autour de la Plaine : nous vous donnons un délai réaliste au téléphone avant de partir."],
        ["Pouvez-vous changer la serrure d'un logement social ?", "Oui, pour la porte de votre logement. Pour les parties communes (hall, local poubelles, caves), c'est le bailleur ou le syndic qui commande l'intervention, et nous travaillons aussi pour eux."],
        ["Remplacez-vous les vitrines de commerce à Saint-Denis ?", "Oui : mise en sécurité immédiate après la casse, puis remplacement du vitrage aux bonnes dimensions."],
    ],
    'photos' => ['remplacement-vitrine-magasin-aubervilliers', 'remplacement-cylindre-porte-aubervilliers', 'installation-ferme-porte-groom-neuf'],
    'voisines' => ['la-courneuve', 'saint-ouen', 'paris-18', 'pantin'],
],

'pantin' => [
    'nom' => 'Pantin', 'cp' => '93500', 'dep' => 'Seine-Saint-Denis',
    'accroche' => "À quelques minutes d'Aubervilliers par les Quatre-Chemins : dépannage de porte, changement de serrure et vitrerie, de jour comme de nuit.",
    'texte' => [
        "Entre les immeubles anciens proches de Paris, les pavillons et les lofts aménagés dans d'anciens bâtiments industriels le long du canal de l'Ourcq, les portes de Pantin sont très variées. Nous intervenons sur les portes palières, les portes de pavillon et les portes d'immeuble.",
        "Beaucoup de Pantinois nous appellent après une perte de clés ou un emménagement : changer le cylindre est souvent la solution la plus rapide et la plus économique pour être de nouveau le seul à avoir les clés.",
    ],
    'secteurs' => ['Quatre-Chemins', 'Centre – Mairie', 'Église de Pantin', 'Hoche', 'Les Courtillières', 'Petit-Pantin', 'Les Limites', "Bords du canal de l'Ourcq"],
    'faq' => [
        ["Que faire si j'ai perdu mes clés en rentrant à Pantin ?", "Appelez-nous : nous ouvrons la porte, puis nous vous conseillons de changer le cylindre si les clés perdues peuvent être reliées à votre adresse."],
        ["Intervenez-vous sur les portes de pavillon ?", "Oui : serrures en applique, verrous, serrures 3 points, et réglage d'une porte qui frotte et force sur la serrure."],
        ["Combien coûte un changement de cylindre ?", "Le prix dépend du modèle (standard, haute sécurité, certifié A2P) et de sa longueur. Nous vous l'annonçons au téléphone avant de venir."],
    ],
    'photos' => ['installation-serrure-cylindre-laiton', 'pose-verrou-haute-securite', 'changement-vitrage-fenetre-bois'],
    'voisines' => ['paris-19', 'bobigny', 'la-courneuve', 'saint-denis'],
],

'la-courneuve' => [
    'nom' => 'La Courneuve', 'cp' => '93120', 'dep' => 'Seine-Saint-Denis',
    'accroche' => "Commune voisine d'Aubervilliers : nous arrivons vite pour une ouverture de porte, une serrure à remplacer ou un ferme-porte cassé.",
    'texte' => [
        "Grands ensembles comme les Quatre-Mille, résidences récentes, pavillons des Six-Routes : nous connaissons les portes palières et les portes d'immeuble du secteur, et nous intervenons aussi bien pour les particuliers que pour les gardiens et les bailleurs.",
        "Une porte de hall qui ne se referme plus laisse l'immeuble ouvert à tous. Nous remplaçons et réglons les ferme-portes (grooms) pour que la porte se referme doucement et se verrouille à chaque passage.",
    ],
    'secteurs' => ['Centre-ville', 'Les Quatre-Mille', 'Les Six-Routes', 'Gare de La Courneuve – Aubervilliers', 'Abords du parc Georges-Valbon'],
    'faq' => [
        ["Réglez-vous les ferme-portes des halls d'immeuble ?", "Oui. Nous remplaçons le groom usé et réglons sa vitesse de fermeture pour que la porte se verrouille sans claquer."],
        ["Je suis locataire : qui paie le changement de serrure ?", "En général, l'entretien courant et le remplacement après une perte de clés sont à la charge du locataire, tandis qu'une serrure usée par le temps relève du propriétaire. En cas de doute, vérifiez votre bail."],
        ["Intervenez-vous la nuit à La Courneuve ?", "Oui, 24h/24. Le tarif de nuit vous est annoncé avant le déplacement."],
    ],
    'photos' => ['installation-ferme-porte-groom-neuf', 'ancien-groom-a-remplacer', 'porte-entree-serrure-verrou-pose'],
    'voisines' => ['saint-denis', 'drancy', 'le-bourget', 'bobigny'],
],

'saint-ouen' => [
    'nom' => 'Saint-Ouen-sur-Seine', 'cp' => '93400', 'dep' => 'Seine-Saint-Denis',
    'accroche' => "Ouverture de porte, changement de serrure et vitrerie pour les particuliers, les commerces et les puces, 24h/24.",
    'texte' => [
        "Du Vieux Saint-Ouen aux immeubles récents des Docks, on trouve à Saint-Ouen des portes très récentes comme des portes anciennes. Nous adaptons la solution : cylindre haute sécurité sur une porte blindée récente, ou remplacement complet d'une vieille serrure qui ne ferme plus correctement.",
        "Les boutiques et stands proches du marché aux puces ont besoin de fermetures fiables : serrures de porte, verrous supplémentaires et vitrages de devanture.",
    ],
    'secteurs' => ['Vieux Saint-Ouen', 'Mairie de Saint-Ouen', 'Les Docks', 'Garibaldi', 'Michelet', 'Abords du marché aux puces'],
    'faq' => [
        ["Intervenez-vous pour les commerces des puces ?", "Oui, avant l'ouverture ou après la fermeture si besoin, pour ne pas bloquer votre activité."],
        ["Ma porte blindée ne ferme plus bien, que faire ?", "Souvent, la porte s'est affaissée et force sur les pênes. Un réglage suffit parfois ; sinon, nous remplaçons le cylindre ou le mécanisme."],
        ["Venez-vous aussi dans le nord de Paris ?", "Oui, dans le 17e, le 18e et le 19e arrondissement."],
    ],
    'photos' => ['porte-entree-serrure-verrou-pose', 'vitrine-cassee-commerce-ile-de-france', 'installation-serrure-cylindre-laiton'],
    'voisines' => ['saint-denis', 'paris-18', 'paris-19', 'la-courneuve'],
],

'bobigny' => [
    'nom' => 'Bobigny', 'cp' => '93000', 'dep' => 'Seine-Saint-Denis',
    'accroche' => "Dans la préfecture de la Seine-Saint-Denis, nous dépannons rapidement les logements, les commerces et les bureaux, jour et nuit.",
    'texte' => [
        "Autour du centre et de Pablo-Picasso se trouvent de nombreux bureaux et administrations ; plus loin, des quartiers résidentiels et des pavillons. Nous intervenons sur les portes de logement comme sur les accès professionnels : serrures, cylindres, ferme-portes et vitrages.",
        "Après une tentative d'effraction, nous sécurisons la porte le jour même et nous vous remettons une facture détaillée, utile pour votre déclaration à l'assurance.",
    ],
    'secteurs' => ['Centre-ville – Pablo-Picasso', "L'Abreuvoir", "L'Étoile", 'Karl-Marx', "Abords de l'hôpital Avicenne"],
    'faq' => [
        ["Que faire après une tentative d'effraction ?", "Ne touchez à rien, déposez plainte, puis appelez-nous : nous sécurisons la porte et vous fournissons une facture pour l'assurance."],
        ["Intervenez-vous dans les bureaux et les administrations ?", "Oui, pour les serrures, cylindres, ferme-portes et vitrages des locaux professionnels, avec facture au nom de la structure."],
        ["Proposez-vous des serrures certifiées A2P ?", "Oui, sur demande. Nous vous expliquons les niveaux (1, 2 ou 3 étoiles) et ce que demande votre assureur."],
    ],
    'photos' => ['pose-verrou-haute-securite', 'remplacement-cylindre-porte-aubervilliers', 'installation-ferme-porte-groom-neuf'],
    'voisines' => ['drancy', 'pantin', 'la-courneuve', 'le-bourget'],
],

'drancy' => [
    'nom' => 'Drancy', 'cp' => '93700', 'dep' => 'Seine-Saint-Denis',
    'accroche' => "Pavillons, résidences et commerces : nous intervenons rapidement pour ouvrir, réparer ou sécuriser votre porte.",
    'texte' => [
        "Drancy compte beaucoup de pavillons, avec porte d'entrée, portillon et parfois porte de garage. Nous posons des verrous et des serrures multipoints, remplaçons les cylindres et réglons les portes qui frottent.",
        "Dans les résidences, nous intervenons sur les portes palières, les boîtes aux lettres et les caves, à la demande des occupants comme des syndics.",
    ],
    'secteurs' => ['Centre-ville', "L'Avenir", "L'Économie", 'Le Petit-Drancy', 'Secteurs pavillonnaires'],
    'faq' => [
        ["Pouvez-vous renforcer la porte d'un pavillon ?", "Oui : verrou en applique, serrure 3 points, cornière anti-pince et cylindre haute sécurité."],
        ["Changez-vous les serrures de boîte aux lettres ?", "Oui, avec un modèle adapté à votre boîte. Nous pouvons aussi ouvrir la boîte si la clé est perdue."],
        ["Intervenez-vous le dimanche ?", "Oui, 7j/7. Le prix vous est annoncé avant de partir."],
    ],
    'photos' => ['pose-verrou-haute-securite', 'porte-entree-serrure-verrou-pose', 'changement-vitrage-fenetre-bois'],
    'voisines' => ['le-bourget', 'bobigny', 'la-courneuve', 'saint-denis'],
],

'le-bourget' => [
    'nom' => 'Le Bourget', 'cp' => '93350', 'dep' => 'Seine-Saint-Denis',
    'accroche' => "Intervention rapide pour les particuliers et les entreprises, du centre aux abords de l'aéroport.",
    'texte' => [
        "Petite commune très active, Le Bourget réunit logements, commerces et entreprises liées à l'aéroport et aux salons. Nous intervenons sur les portes d'appartement, de pavillon et de locaux professionnels.",
        "Pour un local d'entreprise, nous pouvons installer plusieurs cylindres qui s'ouvrent avec la même clé (on parle de cylindres « s'entrouvrant »), ce qui simplifie la gestion des clés.",
    ],
    'secteurs' => ['Centre-ville', 'Abords de la gare', "Secteur du musée de l'Air et de l'Espace", "Zones d'activités"],
    'faq' => [
        ["Pouvez-vous mettre plusieurs serrures sur la même clé ?", "Oui, avec des cylindres s'entrouvrant commandés aux bonnes dimensions."],
        ["Intervenez-vous pour les entreprises ?", "Oui, avec devis et facture au nom de la société."],
        ["En combien de temps arrivez-vous ?", "Le Bourget est proche d'Aubervilliers : le délai vous est confirmé au téléphone selon la circulation."],
    ],
    'photos' => ['installation-serrure-cylindre-laiton', 'installation-ferme-porte-groom-neuf', 'remplacement-vitrage-porte-interieure'],
    'voisines' => ['drancy', 'la-courneuve', 'bobigny', 'saint-denis'],
],

'paris-18' => [
    'nom' => 'Paris 18e', 'cp' => '75018', 'dep' => 'Paris', 'nom_long' => 'Paris 18e arrondissement',
    'accroche' => "De la Chapelle à Montmartre, nous venons d'Aubervilliers, juste de l'autre côté du périphérique, pour ouvrir ou sécuriser votre porte.",
    'texte' => [
        "Le 18e compte beaucoup d'immeubles anciens, avec des portes palières en bois et des serrures parfois très usées. Ouverture fine d'une porte claquée, pose d'une serrure 3 points ou d'un verrou : nous choisissons une solution adaptée à la porte et au budget.",
        "Les portes d'immeuble et les halls sont très sollicités : nous remplaçons ferme-portes, serrures de local vélos ou poubelles et boîtes aux lettres pour les syndics et les copropriétés.",
    ],
    'secteurs' => ['La Chapelle', "Goutte-d'Or", 'Marx-Dormoy', 'Simplon', 'Porte de Clignancourt', 'Jules-Joffrin', 'Montmartre', 'Porte de la Chapelle'],
    'faq' => [
        ["Ma porte est claquée : faut-il casser la serrure ?", "Non, dans la plupart des cas. Une porte simplement claquée (non fermée à clé) s'ouvre sans casse."],
        ["Travaillez-vous pour les syndics de copropriété ?", "Oui : portes de hall, ferme-portes, boîtes aux lettres et locaux communs."],
        ["Comment sécuriser une vieille porte en bois ?", "Une serrure 3 points, ou un verrou en applique avec un cylindre haute sécurité, renforce nettement une porte ancienne sans la changer."],
    ],
    'photos' => ['remplacement-cylindre-porte-aubervilliers', 'pose-verrou-haute-securite', 'ancien-groom-a-remplacer'],
    'voisines' => ['paris-19', 'saint-ouen', 'saint-denis', 'pantin'],
],

'paris-19' => [
    'nom' => 'Paris 19e', 'cp' => '75019', 'dep' => 'Paris', 'nom_long' => 'Paris 19e arrondissement',
    'accroche' => "Voisins directs d'Aubervilliers, nous intervenons vite de la Porte de la Villette aux Buttes-Chaumont.",
    'texte' => [
        "Grands ensembles le long des boulevards des Maréchaux, immeubles anciens vers Belleville et Jaurès, résidences récentes autour du bassin de la Villette : nous intervenons sur tous les types de portes, de la porte palière classique à la porte blindée.",
        "Après un cambriolage ou une perte de clés, nous remplaçons le cylindre le jour même pour que vous soyez de nouveau en sécurité chez vous.",
    ],
    'secteurs' => ['Porte de la Villette', 'Flandre', 'Crimée', 'Stalingrad', 'Jaurès', 'Buttes-Chaumont', 'Place des Fêtes', 'Belleville'],
    'faq' => [
        ["Combien de temps pour venir dans le 19e ?", "Nous sommes basés juste à côté, à Aubervilliers : le délai vous est confirmé au téléphone avant le départ."],
        ["Remplacez-vous les vitrages de porte d'immeuble ?", "Oui, y compris les vitrages armés ou feuilletés des portes de hall."],
        ["Faut-il prévenir le syndic pour changer ma serrure ?", "Non pour la porte de votre logement. Pour la porte d'immeuble ou les parties communes, c'est le syndic qui décide."],
    ],
    'photos' => ['installation-ferme-porte-groom-neuf', 'remplacement-vitrage-porte-interieure', 'installation-serrure-cylindre-laiton'],
    'voisines' => ['paris-18', 'pantin', 'saint-denis', 'la-courneuve'],
],

'montreuil' => [
    'nom' => 'Montreuil', 'cp' => '93100', 'dep' => 'Seine-Saint-Denis',
    'accroche' => "Du Bas-Montreuil aux Murs à pêches, nous venons d'Aubervilliers pour ouvrir, réparer ou sécuriser votre porte, de jour comme de nuit.",
    'texte' => [
        "Montreuil mélange maisons de ville, anciens ateliers transformés en lofts, immeubles des années 1970 et résidences neuves. Les portes y sont donc très différentes : porte de pavillon avec serrure en applique, porte d'atelier vitrée, porte palière blindée. Nous adaptons la méthode à chacune.",
        "Beaucoup d'habitants nous appellent aussi pour des travaux sans urgence : remplacer une vieille serrure par une serrure 3 points, poser un verrou, changer une porte intérieure ou un vitrage de fenêtre en bois.",
    ],
    'secteurs' => ['Bas-Montreuil', 'Croix-de-Chavaux', 'Centre – Mairie', 'La Boissière', 'Murs à pêches', 'Montreau', 'Ruffins', 'Villiers – Barbusse'],
    'faq' => [
        ["Combien de temps pour qu'un serrurier arrive à Montreuil ?", "Comptez en général 30 à 45 minutes depuis Aubervilliers, selon l'heure et la circulation sur l'A86 ou le périphérique. Le délai exact vous est donné au téléphone avant le départ."],
        ["Intervenez-vous sur les portes d'atelier et de loft ?", "Oui : serrures de grandes portes vitrées, verrous, cylindres et remplacement de vitrage."],
        ["Pouvez-vous remplacer une porte intérieure dans une maison ?", "Oui. Nous prenons les mesures, posons la porte, l'ajustons et installons la poignée."],
    ],
    'photos' => ['pose-porte-interieure-menuiserie', 'pose-verrou-haute-securite', 'fenetre-bois-double-vitrage-pose'],
    'voisines' => ['bondy', 'pantin', 'bobigny', 'paris-19'],
],

'bondy' => [
    'nom' => 'Bondy', 'cp' => '93140', 'dep' => 'Seine-Saint-Denis',
    'accroche' => "Le long du canal de l'Ourcq, nous intervenons à Bondy pour une porte claquée, une serrure à changer ou une vitre cassée.",
    'texte' => [
        "À Bondy, une grande partie des logements sont des pavillons et des petites copropriétés. Une porte de pavillon a souvent plusieurs points de fermeture et un verrou : nous savons les ouvrir proprement et les remplacer quand ils sont usés.",
        "Pour les copropriétés et les commerces du centre-ville, nous remplaçons les ferme-portes de hall, les serrures de local et les vitrages de porte d'entrée.",
    ],
    'secteurs' => ['Centre-ville', 'Bondy Nord', 'Bondy Sud', 'Saule-Blanc', 'Pont-de-Bondy', "Abords du canal de l'Ourcq"],
    'faq' => [
        ["En combien de temps arrivez-vous à Bondy ?", "Comptez en général 25 à 40 minutes depuis Aubervilliers selon la circulation. Nous vous donnons un délai précis au téléphone."],
        ["Ma porte de pavillon ne ferme plus à clé, que faire ?", "Souvent, la porte a bougé et la serrure force. Nous réglons la porte et la gâche, ou remplaçons la serrure si elle est usée."],
        ["Changez-vous les serrures de portail ?", "Oui, les serrures et cylindres de portail et de portillon."],
    ],
    'photos' => ['porte-entree-serrure-verrou-pose', 'remplacement-cylindre-europeen-porte', 'ferme-porte-hall-immeuble-remplace'],
    'voisines' => ['montreuil', 'bobigny', 'drancy', 'pantin'],
],

'paris-17' => [
    'nom' => 'Paris 17e', 'cp' => '75017', 'dep' => 'Paris', 'nom_long' => 'Paris 17e arrondissement',
    'accroche' => "Des Batignolles aux Ternes, nous intervenons dans tout le 17e pour l'ouverture de porte, la serrurerie et la menuiserie.",
    'texte' => [
        "Le 17e compte beaucoup d'immeubles haussmanniens, avec de lourdes portes palières en bois, des portes de service et des serrures anciennes. Nous ouvrons sans abîmer les boiseries et proposons, si besoin, une serrure 3 points discrète qui respecte le style de la porte.",
        "Dans le nouveau quartier Clichy-Batignolles, les résidences récentes sont équipées de portes blindées et de cylindres sur carte de propriété : nous commandons les cylindres et clés adaptés.",
    ],
    'secteurs' => ['Batignolles', 'Épinettes', 'Clichy-Batignolles', 'Ternes', 'Plaine-Monceau', 'Porte de Clichy', 'Porte Maillot', 'Wagram'],
    'faq' => [
        ["En combien de temps arrivez-vous dans le 17e ?", "Comptez en général 25 à 45 minutes depuis Aubervilliers par le périphérique, selon l'heure. Le délai vous est confirmé au téléphone."],
        ["Pouvez-vous faire refaire des clés sur carte de propriété ?", "Oui, avec la carte et une pièce d'identité. Nous commandons les clés ou un nouveau cylindre auprès du fabricant."],
        ["Intervenez-vous sur les portes haussmanniennes ?", "Oui : ouverture, serrure 3 points, réglage de la porte et remplacement de quincaillerie, en respectant les boiseries."],
    ],
    'photos' => ['installation-serrure-cylindre-laiton', 'remplacement-porte-chambre-menuisier', 'pose-verrou-haute-securite'],
    'voisines' => ['paris-18', 'saint-ouen', 'hauts-de-seine', 'paris-10'],
],

'paris-10' => [
    'nom' => 'Paris 10e', 'cp' => '75010', 'dep' => 'Paris', 'nom_long' => 'Paris 10e arrondissement',
    'accroche' => "Entre la gare du Nord, la gare de l'Est et le canal Saint-Martin, nous dépannons logements, commerces et bureaux 24h/24.",
    'texte' => [
        "Le 10e est un arrondissement très commerçant : boutiques du faubourg Saint-Denis, restaurants du canal, hôtels près des gares. Une vitrine cassée ou un rideau de serrure bloqué ne peut pas attendre : nous mettons le local en sécurité puis remplaçons le vitrage ou la serrure.",
        "Côté logements, les immeubles anciens ont souvent des portes palières fatiguées. Nous remplaçons cylindres et serrures, et posons des verrous pour renforcer les portes d'entrée.",
    ],
    'secteurs' => ['Gare du Nord', "Gare de l'Est", 'Canal Saint-Martin', 'Faubourg Saint-Denis', "Château-d'Eau", 'Porte Saint-Denis', 'Hôpital Saint-Louis', 'Louis-Blanc'],
    'faq' => [
        ["Mon commerce a été cambriolé, que faites-vous ?", "Nous venons mettre la porte ou la vitrine en sécurité, puis nous remplaçons la serrure ou le vitrage. Vous recevez une facture détaillée pour votre assurance."],
        ["En combien de temps arrivez-vous dans le 10e ?", "Comptez en général 20 à 40 minutes depuis Aubervilliers selon la circulation. Nous vous donnons le délai au téléphone."],
        ["Remplacez-vous les vitrines de restaurant et de boutique ?", "Oui, avec un vitrage feuilleté adapté aux vitrines de commerce."],
    ],
    'photos' => ['vitrine-cassee-commerce-ile-de-france', 'remplacement-vitrine-magasin-aubervilliers', 'remplacement-cylindre-porte-aubervilliers'],
    'voisines' => ['paris-18', 'paris-19', 'paris-17', 'pantin'],
],

'hauts-de-seine' => [
    'nom' => 'Hauts-de-Seine', 'cp' => '92', 'dep' => 'Hauts-de-Seine', 'prep' => 'dans les Hauts-de-Seine', 'type' => 'AdministrativeArea',
    'accroche' => "Asnières, Clichy, Gennevilliers, Colombes, Levallois… nous intervenons dans les Hauts-de-Seine pour la serrurerie, la vitrerie et la menuiserie.",
    'texte' => [
        "Depuis Aubervilliers, le nord des Hauts-de-Seine est vite accessible par l'A86 et le périphérique. Nous y intervenons en urgence pour une porte claquée ou une serrure forcée, et sur rendez-vous pour vos travaux : changement de serrure, pose de verrou, remplacement de porte ou de vitrage.",
        "Nous travaillons aussi pour les entreprises et les commerces : serrures de bureaux, ferme-portes, vitrines et portes de locaux techniques, avec devis et facture au nom de la société.",
    ],
    'secteurs' => ['Gennevilliers', 'Asnières-sur-Seine', 'Clichy', 'Levallois-Perret', 'Colombes', 'Bois-Colombes', 'Courbevoie', 'Nanterre'],
    'faq' => [
        ["Venez-vous dans tout le 92 ?", "Oui. Le nord du département (Gennevilliers, Asnières, Clichy, Colombes) est le plus rapide à rejoindre depuis Aubervilliers ; pour le sud, le délai vous est annoncé au téléphone."],
        ["Le déplacement coûte-t-il plus cher dans le 92 ?", "Le prix complet, déplacement compris, vous est annoncé avant que nous partions. Pas de surprise à l'arrivée."],
        ["Faites-vous des installations sur rendez-vous ?", "Oui : serrures 3 points, verrous, cylindres haute sécurité, portes et fenêtres, à la date qui vous convient."],
    ],
    'photos' => ['pose-poignee-serrure-porte-entree', 'fenetre-bois-double-vitrage-pose', 'installation-ferme-porte-groom-neuf'],
    'voisines' => ['saint-ouen', 'paris-17', 'saint-denis', 'val-d-oise'],
],

'val-d-oise' => [
    'nom' => "Val-d'Oise", 'cp' => '95', 'dep' => "Val-d'Oise", 'prep' => "dans le Val-d'Oise", 'type' => 'AdministrativeArea',
    'accroche' => "Sarcelles, Garges-lès-Gonesse, Argenteuil, Gonesse… nous intervenons dans le Val-d'Oise pour vos portes, serrures et vitrages.",
    'texte' => [
        "Le sud-est du Val-d'Oise est à peu de distance d'Aubervilliers par l'A1 et l'A3. Nous y dépannons les particuliers 24h/24 : porte claquée, clé cassée dans la serrure, serrure forcée après une tentative d'effraction.",
        "Pavillons, copropriétés et commerces : nous installons aussi des serrures multipoints, des verrous et des ferme-portes, et nous remplaçons portes intérieures et vitrages sur rendez-vous.",
    ],
    'secteurs' => ['Sarcelles', 'Garges-lès-Gonesse', 'Gonesse', 'Villiers-le-Bel', 'Argenteuil', 'Saint-Gratien', 'Ermont', 'Goussainville'],
    'faq' => [
        ["En combien de temps arrivez-vous dans le Val-d'Oise ?", "Cela dépend de la ville et de l'heure. Sarcelles ou Garges sont rapides à rejoindre par l'A1 ; pour les villes plus éloignées, le délai vous est annoncé au téléphone."],
        ["Changez-vous les serrures de pavillon et de portail ?", "Oui : serrures de porte d'entrée, de garage, de portail et de portillon."],
        ["Fournissez-vous une facture pour l'assurance ?", "Oui, une facture détaillée est remise après chaque intervention."],
    ],
    'photos' => ['changement-porte-entree-appartement', 'pose-verrou-haute-securite', 'extraction-cylindre-bloque'],
    'voisines' => ['saint-denis', 'le-bourget', 'hauts-de-seine', 'la-courneuve'],
],

];
