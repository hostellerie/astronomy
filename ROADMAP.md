# Astronomy — Roadmap de développement

Mise à jour : 20 décembre 2026  
Statut : finalisation du candidat de développement 0.3.1 ; aucune release officielle.
Dépôt : https://github.com/hostellerie/astronomy

## Mission

Créer un plugin natif pour Geeklog affichant, dans des blocs configurables, des informations astronomiques fiables, accessibles et élégantes. Priorité : phase lunaire du jour, sans API tierce ni connexion Internet. Le plugin doit rester léger, maintenable, multilingue et compatible avec les thèmes Geeklog courants.

## Principes non négociables

- Compatibilité du code du plugin avec **PHP 5.6 jusqu'aux versions PHP 8.x effectivement testées** : pas de syntaxe PHP 7+/8+ dans le code chargé par PHP 5.6. Ne jamais présenter une version comme testée sans preuve.
- Compatibilité Geeklog à établir empiriquement sur les versions disponibles : utiliser l'autoinstallateur, la configuration, les langues, les blocs et les templates natifs ; ne pas réinventer ces fonctions.
- **Aucune API externe, Composer, cron ou base de données dédiée aux calculs** requis. Bibliothèque mathématique locale documentée, licence compatible avec GPL v2 du dépôt ; provenance, attribution et limitations explicites.
- Les calculs sont indépendants du fuseau horaire (instants en UTC), les dates affichées utilisent le fuseau du site ou un fuseau explicitement configuré. Ne pas confondre illumination, âge synodique, visibilité depuis le sol et phase nommée.
- Sécurité : échappement HTML, validation latitude/longitude/fuseau et paramètres ; pas de XSS via les chaînes traduites ou les réglages. Privilégier SVG statique généré côté serveur, sans scripts ni ressources distantes.
- Rendu responsive et accessible (texte alternatif au visuel, contraste, navigation clavier si nécessaire) dans Denim et Eclipse ; styles CSS encapsulés pour ne pas affecter le thème.
- Documentation d'installation, configuration, dépannage et algorithmes en anglais ; traductions au minimum anglais et français.
- Zéro déploiement en production, zéro release officielle/tag stable sans validation explicite. Les versions ci-dessous représentent des **jalons prévisionnels**, pas des versions publiées.

## Jalons

### 0.1.0-dev — Plugin lunaire utilisable, prêt pour essais [P0]

- [x] Examiner versions Geeklog, conventions des plugins officiels, installations et environnements de test disponibles ; documenter la matrice de compatibilité réelle.
- [x] Installer/désinstaller proprement via le mécanisme natif Geeklog, sans casser la configuration ni supprimer involontairement les données utilisateur lors d'une mise à jour.
- [x] Mettre en place un **bloc PHP Geeklog** « Moon Today » réellement installable/activable : phase nommée (8 phases), dessin SVG progressif et réaliste de la portion éclairée, illumination (%), âge de la Lune (jours), dates des prochaines nouvelle lune et pleine lune.
- [x] Traiter correctement croissant/décroissant, nouvelle et pleine lune, hémisphères et éventuelle convention d'orientation graphique ; indiquer les approximations.
- [x] Configuration native Geeklog : activation des informations, langue, fuseau horaire, taille, couleurs simples ; valeurs par défaut harmonieuses. Ne demander latitude/longitude que pour les fonctions dépendant de l'observateur.
- [x] Cache quotidien ou durée paramétrée raisonnable selon les données, avec invalidation sur modification des paramètres ; ne pas arrondir les instants de phase dans les calculs internes.
- [x] Documentation utilisateur intégrée à l'administration, README, CHANGELOG, fichier de licence, captures d'écran de test et exemple de configuration.
- [x] Tests automatisés de l'algorithme et de la syntaxe PHP 5.6 ; tests manuels du bloc en thème Denim et Eclipse, sur desktop/mobile, si ces environnements existent.
- [x] Tests avec des éphémérides reconnues (p. ex. données de l'USNO ou de la NASA) sur plusieurs périodes, années bissextiles, frontières UTC/date et cas proches des transitions. Définir et publier une tolérance temporelle réaliste selon l'algorithme ; signaler si la précision est insuffisante.
- [x] GitHub Actions : analyse syntaxique PHP multi-version (5.6 via conteneur/outil adapté, puis versions modernes accessibles), tests unitaires et génération d'un ZIP de développement conforme à l'arborescence attendue par Geeklog.

### 0.2.0-dev — Soleil et heures locales [P1]

- [x] Bloc « Sun Today » : lever/coucher du Soleil, midi solaire, durée du jour, avec latitude/longitude et fuseau.
- [ ] Bloc « Daylight » : évolution de la durée du jour, claire et non trompeuse.
- [x] Gestion explicite des jours sans lever ou sans coucher du Soleil en zones polaires.
- [x] Tests des coordonnées, décalages DST et changements de date ; contrôle de précision et source algorithmique.

### 0.3.0-dev — Éphémérides et calendrier [P2]

- [x] Bloc « Lunar Calendar » : dates des quatre phases principales sur le mois, navigation accessible si pertinente.
- [ ] Lever/coucher de Lune et autres données d'observateur uniquement si précision et maintenance sont acceptables ; distinguer date astronomique et visibilité observée.
- [x] Bloc « Seasons » : solstices et équinoxes ; préciser hémisphère et fuseau.
- [x] Personnalisation optionnelle, sans constructeur de pages ni dépendances externes.

### 0.4.0-dev — Éphémérides internationales et sélection géographique

- [ ] Ajouter en haut de /astronomy/ un sélecteur facultatif pays puis ville, avec recherche, capitale par défaut et principales villes ; prévoir un retour à la localisation du site.
- [ ] Embarquer un catalogue JSON local de pays, villes, coordonnées et fuseaux IANA ; vérifier licence, provenance, couverture et traductions. Aucun service externe obligatoire.
- [ ] Mémoriser facultativement le dernier lieu choisi, sans modifier la configuration globale ; conserver la localisation administrateur dans les blocs latéraux et centerblock.
- [ ] Adapter horaires solaires, durée du jour, calendrier local, dates des événements, orientation lunaire conventionnelle et saisons à la localisation ; partager les calculs lunaires indépendants du lieu.
- [ ] Adapter le cache natif : clés normalisées par site, lieu, date et fuseau selon les dépendances ; nombre d'entrées strictement borné, validation des identifiants, protection contre les requêtes arbitraires et tests de charge.
- [ ] Préserver PHP 5.6, Geeklog 2.2.2+, Denim/Eclipse, EN/FR, accessibilité et fonctionnement hors ligne. Tester notamment pays à plusieurs fuseaux, hémisphères, changements d'heure et zones polaires.

### 0.5.0-dev — Localisation facultative et liens partageables

- [ ] Étudier la géolocalisation navigateur sur consentement explicite, sans transmission à un service tiers ni conservation de coordonnées précises par défaut ; prévoir un repli manuel.
- [ ] Proposer des URL géographiques stables et partageables (ex. /astronomy/france/paris/), compatibles avec le routage Geeklog et des identifiants non ambigus.

### 0.6.0-dev — SEO des éphémérides locales

- [ ] Étudier titres et descriptions localisés, URL canoniques, maillage interne et indexation sélective des pages apportant une valeur éditoriale réelle ; éviter les pages dupliquées et l'indexation massive de combinaisons arbitraires.

### 1.0.0 — Stabilisation [P3, soumise à validation]

- [ ] Audit complet : conformité Geeklog, sécurité, accessibilité, performances, i18n et validation astronomique.
- [ ] Matrice de compatibilité publiée, couverture des fonctions critiques et guide de migration.
- [ ] ZIP installable validé, notices et captures ; aucune release stable sans accord du mainteneur.

## Qualification du candidat 0.3.0

- ZIP natif installé : Geeklog 2.2.2 / PHP 5.6.40 et Geeklog 2.2.3 Beta 2 / PHP 8.4.27, Debian ARM64. Denim et Eclipse, trois largeurs Chromium (320/390/1280 px), français et anglais. Mise à jour simulée, désinstallation et réinstallation natives vérifiées sur 2.2.2.
- Sur les données de référence USNO comparées : 299 phases, écart maximal de 44 s ; 14 mesures d’illumination, 0,45 point au maximum ; 18 heures solaires, 45 s au maximum ; 12 instants saisonniers, 49 s au maximum. Ces échantillons ne garantissent pas la même précision partout. Voir [Lune](docs/moon.md) et [Soleil et saisons](docs/sun.md).
- Les fonctionnalités Daylight autonome et lever/coucher de Lune restent hors périmètre de la première livraison. Ni release stable ni déploiement en production. Non qualifiés : Safari, Firefox, lecteurs d’écran réels et PostgreSQL (pas de table Astronomy).

## Qualification complémentaire du candidat 0.3.1

- Affichage indépendant des modules sur la page complète et dans les blocs. Mise à jour additive depuis 0.3.0 : les réglages précédents sont repris et les trois promotions restent désactivées par défaut. La limitation des blocs à l’accueil s’appuie sur Geeklog ; l’encart central ne remplace aucun article. Le menu requiert un thème qui affiche les éléments natifs des plugins.
- Cache Geeklog persistant et borné : Lune 15 min, Soleil/saisons 24 h et calendrier 30 j au maximum. Recalcul des résultats qui changent au passage du jour, du mois, de la nouvelle/pleine lune ou d’un solstice/équinoxe. La phase et l’illumination indicatives restent rafraîchies au plus toutes les 15 min en temps normal. Pas de cache HTML.

### Mesures locales, Debian 13 ARM64, PHP 8.4.27

| Mesure (médiane) | Cache natif froid | Cache natif chaud | Sans persistance native |
| --- | ---: | ---: | ---: |
| Calcul et cache seuls : 41 requêtes par mode | 2,841 ms | 0,602 ms | 1,752 ms |
| Page Geeklog intégrale : 31 requêtes par mode | 101,1 ms | 106,3 ms | 97,7 ms |
| CPU PHP, page intégrale | 44,28 ms | 43,73 ms | 43,86 ms |

Le scénario instrumenté affichait huit cartes (deux exemplaires de chaque module sous Geeklog 2.2.3 Beta 2 et Denim), mais seulement quatre calculs à froid et sans persistance, zéro à chaud. Le pic PHP est resté proche de 1,55 Mo. Le cache réduit le travail de calcul, mais aucun gain de latence de la page entière n’a été observé sur ce banc. Le nettoyage natif du cache a déclenché un recalcul complet à la requête suivante. Vérification multisite à URL et répertoire de cache partagés, préfixes SQL distincts ; cinq entrées par site au maximum (~3 Ko de données mesurées après navigation dans 12 mois).

## Critères d'acceptation de 0.1.0-dev

1. Installation Geeklog de test réussie et bloc visible immédiatement après son activation, sans modification manuelle de `lib-custom.php`.
2. Fonctionnement sans réseau, Composer ni tâche planifiée.
3. Code exécutable et analysable sous PHP 5.6 ; tests sur chaque version effectivement disponible ; incompatibilités Geeklog/PHP clairement séparées.
4. Exactitude contrôlée des phases et de leurs instants, dont cas limites et traversées de fuseaux ; tolérances et références écrites.
5. SVG/HTML/CSS sans déformation, scripts injectés, débordement de bloc ni conflit avec Denim et Eclipse.
6. Documentation claire de la configuration, de l'activation et de la résolution des problèmes.
7. Tests CI verts, archive de développement téléchargeable et compte rendu des tests réels, des points non vérifiés et des URL locales si disponibles.

## Organisation et suivi

- `ROADMAP.md` : **source unique** des priorités et critères d'acceptation.
- `CHANGELOG.md` : changements effectivement livrés, distincts des intentions.
- `README.md` : installation, présentation, versions compatibles et liens vers roadmap/documentation.
- Utiliser Issues/PR uniquement pour défauts concrets ou revues complexes, pas pour dupliquer chaque case.
- Synchroniser au besoin le suivi transversal Geeklog et Memorandum, sans créer de documents redondants.

## Directives pour le développement autonome

Travailler sur une branche de développement, implémenter et tester un jalon cohérent avant d'élargir le périmètre. Préserver la simplicité de l'interface et réutiliser l'architecture Geeklog. Corriger les anomalies découvertes en autonomie. Ne jamais inventer des résultats de test ni annoncer une compatibilité non vérifiée. Fournir commit(s), PR éventuelle, synthèse des tests, captures, ZIP dev et limitations. Ne pas fusionner/déployer/publier de release sans autorisation explicite.
