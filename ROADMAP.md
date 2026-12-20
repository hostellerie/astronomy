# Astronomy — Roadmap de développement

Mise à jour : 20 décembre 2026  
Statut : projet initial, aucune version du plugin encore publiée.  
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

- [ ] Examiner versions Geeklog, conventions des plugins officiels, installations et environnements de test disponibles ; documenter la matrice de compatibilité réelle.
- [ ] Installer/désinstaller proprement via le mécanisme natif Geeklog, sans casser la configuration ni supprimer involontairement les données utilisateur lors d'une mise à jour.
- [ ] Mettre en place un **bloc PHP Geeklog** « Moon Today » réellement installable/activable : phase nommée (8 phases), dessin SVG progressif et réaliste de la portion éclairée, illumination (%), âge de la Lune (jours), dates des prochaines nouvelle lune et pleine lune.
- [ ] Traiter correctement croissant/décroissant, nouvelle et pleine lune, hémisphères et éventuelle convention d'orientation graphique ; indiquer les approximations.
- [ ] Configuration native Geeklog : activation des informations, langue, fuseau horaire, taille, couleurs simples ; valeurs par défaut harmonieuses. Ne demander latitude/longitude que pour les fonctions dépendant de l'observateur.
- [ ] Cache quotidien ou durée paramétrée raisonnable selon les données, avec invalidation sur modification des paramètres ; ne pas arrondir les instants de phase dans les calculs internes.
- [ ] Documentation utilisateur intégrée à l'administration, README, CHANGELOG, fichier de licence, captures d'écran de test et exemple de configuration.
- [ ] Tests automatisés de l'algorithme et de la syntaxe PHP 5.6 ; tests manuels du bloc en thème Denim et Eclipse, sur desktop/mobile, si ces environnements existent.
- [ ] Tests avec des éphémérides reconnues (p. ex. données de l'USNO ou de la NASA) sur plusieurs périodes, années bissextiles, frontières UTC/date et cas proches des transitions. Définir et publier une tolérance temporelle réaliste selon l'algorithme ; signaler si la précision est insuffisante.
- [ ] GitHub Actions : analyse syntaxique PHP multi-version (5.6 via conteneur/outil adapté, puis versions modernes accessibles), tests unitaires et génération d'un ZIP de développement conforme à l'arborescence attendue par Geeklog.

### 0.2.0-dev — Soleil et heures locales [P1]

- [ ] Bloc « Sun Today » : lever/coucher du Soleil, midi solaire, durée du jour, avec latitude/longitude et fuseau.
- [ ] Bloc « Daylight » : évolution de la durée du jour, claire et non trompeuse.
- [ ] Gestion explicite des jours sans lever ou sans coucher du Soleil en zones polaires.
- [ ] Tests des coordonnées, décalages DST et changements de date ; contrôle de précision et source algorithmique.

### 0.3.0-dev — Éphémérides et calendrier [P2]

- [ ] Bloc « Lunar Calendar » : dates des quatre phases principales sur le mois, navigation accessible si pertinente.
- [ ] Lever/coucher de Lune et autres données d'observateur uniquement si précision et maintenance sont acceptables ; distinguer date astronomique et visibilité observée.
- [ ] Bloc « Seasons » : solstices et équinoxes ; préciser hémisphère et fuseau.
- [ ] Personnalisation optionnelle, sans constructeur de pages ni dépendances externes.

### 1.0.0 — Stabilisation [P3, soumise à validation]

- [ ] Audit complet : conformité Geeklog, sécurité, accessibilité, performances, i18n et validation astronomique.
- [ ] Matrice de compatibilité publiée, couverture des fonctions critiques et guide de migration.
- [ ] ZIP installable validé, notices et captures ; aucune release stable sans accord du mainteneur.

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
