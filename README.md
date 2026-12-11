# SIGES — Système Intégré de Gestion des Établissements Scolaires

Application web multi-établissements (Laravel 12, PostgreSQL), en anglais par défaut, avec le français comme seconde langue.

## Installation

Prérequis : PHP 8.2+ avec `pdo_pgsql`, `mbstring`, `gd` et `intl`, Composer, ainsi que PostgreSQL 14+.

```bash
composer install
cp .env.example .env          # puis renseigner DB_* (DB_DATABASE=SIGES)
php artisan key:generate
php artisan migrate --seed    # structure + données de démonstration
php artisan storage:link
php artisan serve             # http://127.0.0.1:8000
php artisan queue:work        # dans un 2e terminal : PDF en arrière-plan, e-mails, SMS
```

Pour remettre la démo à zéro : `php artisan migrate:fresh --seed` (cette commande **efface toute la base**).

**Le traitement en arrière-plan (`queue:work`) doit tourner en permanence**, sinon les PDF restent « en attente » et les e-mails et SMS ne partent pas.

Tâche planifiée (production) : `* * * * * php artisan schedule:run`. Elle lance :

| Commande | Fréquence | Rôle |
|---|---|---|
| `siges:outbox` | chaque minute | transforme les événements en notifications (application, e-mail, SMS) |
| `siges:deliveries:resume` | toutes les 5 min | relance les envois e-mail/SMS restés en attente |
| `siges:documents:purge` | toutes les heures | supprime les PDF générés expirés |

### E-mails et SMS

- E-mail : configurer `MAIL_*` dans `.env` (par défaut `MAIL_MAILER=log`, les messages sont écrits dans `storage/logs`).
- SMS : `SIGES_SMS_DRIVER` vaut `log` (par défaut, rien n'est envoyé), `twilio` (`TWILIO_SID`, `TWILIO_TOKEN`, `TWILIO_FROM`) ou `http` (passerelle générique : `SIGES_SMS_HTTP_URL`, `SIGES_SMS_HTTP_TOKEN`, qui reçoit un POST JSON `{to, message, sender}`).
- Chaque établissement active ou non les e-mails et les SMS dans ses paramètres. Chaque utilisateur choisit ses canaux et son téléphone dans son profil. Les parents sans compte reçoivent aussi les messages, à l'adresse et au téléphone de leur fiche.
- L'historique des envois est dans **Paramètres → E-mails et SMS**. Un envoi est retenté 3 fois avec un délai croissant, puis il peut être relancé à la main.

### Sécurité au niveau des lignes (RLS PostgreSQL)

Après chaque `migrate`, SIGES installe une politique `siges_tenant_isolation` sur toutes les tables qui ont une colonne `school_id`. L'application bascule ensuite sur le rôle `siges_app` (`SET ROLE`) et transmet l'établissement courant. Une requête SQL qui oublierait le filtre ne voit donc que les lignes de l'établissement actif.

- `php artisan siges:rls` (ré)installe les politiques ; `php artisan siges:rls --off` les retire.
- `SIGES_RLS=false` désactive la RLS. `SIGES_RLS_ROLE` change le nom du rôle (par défaut `siges_app`).
- En production, connectez l'application avec un **utilisateur PostgreSQL non super-utilisateur**. Un super-utilisateur peut revenir en arrière avec `RESET ROLE`, et une injection SQL pourrait alors contourner la RLS.

## Comptes de démonstration

Mot de passe commun : `Siges@2026`

| Compte | Rôle |
|---|---|
| superadmin@siges.test | Super administrateur (plateforme uniquement) |
| promoter@greenfield.test | Promoteur (gère son établissement) |
| director@greenfield.test | Directeur des études (interface en français) |
| accountant@greenfield.test | Comptable |
| teacher@greenfield.test | Enseignant (Mathématiques) |
| parent@greenfield.test | Parent (portail) |
| Matricule `GSS-2026-0001`, onglet « Élève » | Élève (portail), enfant du parent de démonstration |

**Mot de passe des élèves**

Un élève se connecte avec son matricule, dans l'onglet « Élève » de la page de connexion.

1. Sur la page d'une classe, le bouton **Fiches d'accès des élèves** produit un PDF à découper : une fiche par élève, avec son matricule et un mot de passe provisoire. Les comptes manquants sont créés à ce moment-là.
2. À la première connexion, l'élève doit choisir son propre mot de passe. Le mot de passe provisoire ne fonctionne plus ensuite.
3. Réimprimer les fiches donne un nouveau mot de passe provisoire aux élèves qui ne se sont jamais connectés. Ceux qui ont déjà choisi le leur le gardent.
4. Si un élève perd son mot de passe, utilisez « Nouveau mot de passe » sur sa fiche élève.

**Qui fait quoi**

- **Super administrateur** : il gère **uniquement la plateforme** et n'entre jamais dans un établissement.
  - Il crée les établissements, les active ou désactive, et choisit leurs modules.
  - Il crée les promoteurs (un ou plusieurs par établissement), les désactive et réinitialise leur mot de passe, ainsi que les autres super administrateurs.
  - Il supervise la plateforme : journal d'audit et e-mails/SMS de tous les établissements, en lecture.
  - Il ne gère ni les comptes du personnel d'un établissement, ni ses rôles, ni ses permissions, ni ses données (élèves, notes, finances…).
- **Promoteur** : il gère **tout son établissement**, et seulement le sien.
  - Il détient automatiquement toutes les permissions des modules activés pour son établissement. Un module désactivé par la plateforme l'est aussi pour lui.
  - Il crée les comptes de son personnel (comptable, secrétaire, enseignants…) et leur donne des rôles.
  - Il règle les permissions de chaque rôle, module par module (Administration → Rôles et permissions).
  - Le rôle Promoteur est verrouillé : il ne se modifie pas, ne se supprime pas et ne se donne pas depuis l'établissement, seulement depuis la plateforme. Le compte d'un promoteur reste toujours actif côté établissement.

Le jeu de démonstration correspond à l'établissement « Greenfield Secondary School » (code GSS), année 2026-2027 avec 3 trimestres. Il contient :

- 3 classes (Grade 8 : 30 élèves, Grade 9 : 25, Grade 10 : 35) ;
- 6 matières et 6 enseignants ;
- les emplois du temps ;
- des notes du trimestre 1 déjà validées ;
- un examen prêt à être réparti dans 3 salles de 30 places.

## Architecture (DDD)

```
app/Domain/<Contexte>/        Modèles, énumérations et règles métier pures
                              (AverageCalculator, RoomAllocator, TimeSlot…)
app/Application/<Contexte>/   Services de cas d'usage (inscription, saisie des notes,
                              bulletins, répartition, facturation…)
app/Infrastructure/           Audit, Outbox transactionnel, Traduction, PDF
app/Http/                     Contrôleurs, middlewares (tenant, langue, sécurité)
config/siges.php              Catalogue des permissions, rôles par défaut, réglages par défaut
resources/lang/               fr.json (phrases) et {en,fr}/enums.php (statuts, jours, permissions…)
```

### Principes clés

- **Isolation par établissement.** Chaque modèle `BelongsToSchool` reçoit un filtre global (`SchoolScope`) et son `school_id` est rempli automatiquement. Une écriture vers un autre établissement est refusée. Le super administrateur gère uniquement la plateforme (établissements, modules, administrateurs) : il n'entre jamais dans un établissement et garde toujours le logo et les couleurs SIGES.
- **Permissions.** Elles sont configurables par rôle et par établissement. Chaque permission est une *Gate* (`can:students.view`, etc.).
- **Moyennes.** Trois poids sont gérés séparément :
  - le coefficient de l'évaluation, à l'intérieur de sa catégorie ;
  - le poids de la catégorie, défini par le workflow versionné ;
  - le coefficient de la matière, pour la moyenne générale.

  La règle d'absence (`exclude` ou `zero`) se règle par établissement.
- **Cycles de vie.** Chaque entité qui a un statut suit une machine à états explicite. Les transitions sont contrôlées (permission, motif obligatoire si besoin, règles métier) et chaque changement est historisé (qui, quand, pourquoi) dans `status_histories` et dans le journal d'audit. L'historique est affiché sur la fiche de chaque entité.

  | Entité | États |
  |---|---|
  | Année scolaire | Planifiée → Active → Clôturée → Archivée. La clôture est refusée tant que des bulletins sont en validation ; elle ferme les périodes et termine les inscriptions. |
  | Période | Ouverte ⇄ Clôturée. La clôture est refusée si des évaluations ne sont pas validées. La réouverture exige un motif, et une période clôturée bloque la saisie des notes. |
  | Élève | Actif, Suspendu, Transféré, Parti, Diplômé, Archivé. Un motif est obligatoire pour la suspension, le transfert et le départ ; ces transitions terminent l'inscription en cours. |
  | Inscription | Active → Transférée / Partie / Terminée. Une réadmission la même année réactive l'inscription et garde le matricule. |
  | Personnel | Actif ⇄ En congé → Parti. |
  | Session d'examen | Brouillon → Répartie → Validée → Terminée → Archivée. La validation vérifie les places ; le déverrouillage exige un motif. |
  | Facture | Impayée / Partielle / Payée (automatique) ; l'annulation est refusée tant qu'il reste des paiements valides. |
  | Document généré | En attente → En cours → Prêt → Expiré, ou Échec, avec relance. |
  | Envoi e-mail/SMS | En attente → En cours → Envoyé, ou Échec, avec relance. |
- **Enseignement supérieur.** Il s'active avec le paramètre « Utiliser les UE et les crédits ECTS », coché d'office pour une université. Les matières sont regroupées en unités d'enseignement (UE) qui portent des crédits, une note de validation et une note éliminatoire facultative. Une UE est acquise si sa moyenne atteint la note de validation. Sinon, elle peut être obtenue par compensation lorsque la moyenne générale atteint la note de validation et qu'aucune note n'est éliminatoire. Les résultats et les bulletins affichent les UE et les crédits obtenus. La décision annuelle peut se baser sur un pourcentage de crédits.
- **Excel.** Les listes d'élèves, les résultats et les débiteurs s'exportent en `.xlsx` (`?format=csv` reste possible). L'import d'élèves accepte les fichiers `.xlsx` et `.csv`. Le lecteur et le rédacteur XLSX sont internes, sans dépendance.
- **PDF en arrière-plan.** Les PDF volumineux, comme les bulletins d'une classe ou les listes d'examen, sont préparés par la file d'attente. L'utilisateur est notifié quand le document est prêt et le retrouve dans **Mes documents** jusqu'à son expiration (`export_retention_days`, 7 jours par défaut).
- **Bulletins.** Ils suivent le cycle Brouillon → Soumis → Validé → Approuvé → Publié → Archivé. Chaque bulletin conserve un instantané de ses données, et une correction après publication crée une nouvelle version sans effacer l'ancienne.
- **Répartition des examens.** Elle est reproductible : la graine aléatoire est enregistrée. En mode « équilibré », chaque classe est répartie proportionnellement dans toutes les salles et les places alternent les classes.
- **Plan des salles dynamique.** Tant qu'il n'est pas validé, le plan suit les inscriptions tout seul. Un nouvel élève est placé dans la salle où sa classe est la moins représentée. Un élève qui part ou change de classe est retiré. Les classes ajoutées à l'examen ou retirées sont prises en compte, et les élèves d'une salle supprimée sont répartis dans les autres salles. Les autres élèves ne changent pas de salle. Les salles peuvent être choisies automatiquement et les élèves déplacés ou échangés par glisser-déposer. Une fois le plan validé, il est figé et les écarts sont signalés. Les élèves et les parents voient leur salle et leur place dans le portail, et les surveillants voient leurs salles sur le tableau de bord.
- **Outbox transactionnel.** Les événements (bulletin publié, paiement, inscription…) sont écrits dans la même transaction que l'action, puis transformés en notifications.

## Affichage sur tous les écrans

L'interface s'adapte aux téléphones, aux tablettes, aux ordinateurs et aux grands écrans. Les règles sont dans `public/css/responsive.css` et `public/js/responsive.js`, chargés après `app.css`.

| Largeur | Affichage |
|---|---|
| ≤ 640 px (téléphone) | Les listes deviennent des fiches : chaque valeur est précédée du titre de sa colonne. Les grilles passent sur une colonne, et les boutons et les filtres prennent toute la largeur. |
| ≤ 900 px (tablette) | Le menu devient un tiroir. Il se ferme avec Échap, en touchant le fond ou en choisissant une page. Les champs passent en 16 px pour éviter le zoom automatique sur iPhone. |
| ≥ 1600 px | Le contenu est centré et sa largeur limitée pour rester lisible. |
| Écrans tactiles | Les boutons et les cases sont plus grands. Dans le plan des salles, on touche un élève puis sa destination, car le glisser-déposer n'existe pas sur les écrans tactiles. |

Les tableaux trop larges (emploi du temps, matrices) défilent horizontalement dans leur cadre, sans élargir la page. Pour garder un tableau en colonnes sur téléphone, ajoutez-lui la classe `no-stack`.

## Tests

La base `SIGES_test` doit exister (voir `phpunit.xml`). Pour lancer deux séries de tests en parallèle, utilisez une autre base : `DB_DATABASE=SIGES_test_bf php artisan test`.

```bash
php artisan test
```

Les tests unitaires couvrent :

- le calcul des moyennes, le classement et les statistiques ;
- la répartition des salles (dont l'exemple 30/25/35 → 3 × 30, la capacité insuffisante et la reproductibilité) ;
- les créneaux horaires.

Les tests fonctionnels couvrent :

- l'isolation entre établissements et les permissions ;
- les matricules, la capacité des classes et les paiements (partiels, trop-perçu refusé, annulation) ;
- les conflits d'emploi du temps, le versionnage des workflows et le cycle de vie des bulletins ;
- les PDF des feuilles de présence ;
- l'ouverture de toutes les pages, en anglais et en français ;
- les cycles de vie (transitions interdites, motifs, historique, effets sur les inscriptions et les périodes) ;
- les crédits ECTS et la compensation, la lecture et l'écriture XLSX, la génération des PDF en arrière-plan, les envois e-mail et SMS et la RLS.

## Limites connues

- Traduction automatique : désactivée par défaut (`SIGES_TRANSLATION_DRIVER=null`). Le pilote LibreTranslate est disponible.
- SMS : le pilote `log` est utilisé par défaut. Il faut configurer Twilio ou une passerelle HTTP pour envoyer de vrais SMS.
- RLS : elle ne protège contre une injection SQL que si l'application se connecte avec un utilisateur PostgreSQL non super-utilisateur.
