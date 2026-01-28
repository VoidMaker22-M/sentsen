# ADMIN GAPS - Fonctionnalités manquantes & Améliorations

**Date:** 2026-01-12
**Version Admin:** 1.0.0
**Objectif:** Inventaire des gaps fonctionnels, UX, sécurité et techniques

---

## A. GAPS MÉTIER (Fonctionnalités core manquantes)

### P0 - Bloquants opérationnels (À implémenter en priorité)

#### 1. Gestion Utilisateurs - Actions admin absentes
**Status:** ❌ Manquant
**Impact:** Impossible de gérer les utilisateurs problématiques
**Détail:**
- Aucune action de blocage/déblocage utilisateur
- Aucune action d'activation/désactivation compte
- Pas de modal de confirmation avec motif obligatoire
- Pas d'historique des actions admin sur un utilisateur

**Solution requise:**
- Endpoints: PATCH /api/admin/users/:id/toggle-active, toggle-block
- UI: Boutons + modal avec champ "motif" obligatoire
- Backend: Logger toutes les actions admin (audit trail)

---

#### 2. Vérification Enseignes - Workflow onboarding incomplet
**Status:** ❌ Manquant
**Impact:** Onboarding manuel impossible, enseignes bloquées en PENDING
**Détail:**
- Pas d'action "Approuver" ou "Rejeter" une enseigne
- Champ `verificationStatus` présent dans le modèle mais pas d'UI
- Documents (NINEA, registre commerce) affichés mais pas de workflow validation
- Pas de notification à l'enseigne après approbation/rejet

**Solution requise:**
- Endpoint: PATCH /api/admin/enseignes/:id/verify
- UI: Boutons Approuver/Rejeter dans drawer détails
- Modal avec motif (surtout pour rejet)
- Email automatique après action

---

#### 3. Commandes - Assignation/Réassignation livreur absente
**Status:** ❌ Manquant
**Impact:** Gestion manuelle des livraisons impossible
**Détail:**
- Commandes restent en "CONFIRMED" sans possibilité d'assigner un livreur
- Pas de liste des livreurs disponibles
- Pas de réassignation si livreur indisponible/problème
- Pas d'annulation supervisée avec motif

**Solution requise:**
- Endpoint: GET /api/admin/livreurs/available (avec filtres zone, véhicule, disponibilité)
- Endpoint: PATCH /api/admin/commandes/:id/assign-livreur
- Endpoint: PATCH /api/admin/commandes/:id/cancel
- UI: Dropdown livreurs disponibles + bouton Assigner
- UI: Bouton Annuler avec modal motif
- Critères assignation: distance, nb commandes en cours, rating, véhicule compatible

---

#### 4. Livraisons - Réassignation et suivi temps réel absents
**Status:** ⚠️ Partiel (liste uniquement)
**Impact:** Impossible de gérer les incidents livraison en temps réel
**Détail:**
- Pas de réassignation si livreur a un problème (panne, accident, retard)
- Tracking GPS absent (carte vide, pas de positions)
- Pas de communication livreur ↔ admin
- Pas d'historique des positions pour analyse post-livraison

**Solution requise:**
- Endpoint: PATCH /api/admin/livraisons/:id/reassign (avec motif)
- Endpoint: GET /api/admin/livraisons/:id/tracking (positions temps réel)
- WebSocket ou polling (5-10s) pour mise à jour positions
- UI: Carte interactive avec marqueur livreur + trajet
- UI: Bouton "Contacter livreur" (SMS/appel via Twilio)
- Backend: Historiser toutes les positions (table tracking_history)

---

#### 5. Paiements Ledger - Blocage missions livreurs absent
**Status:** ⚠️ Partiel (UI bouton mais disabled)
**Impact:** Impossible de bloquer temporairement un livreur pour problème comptable
**Détail:**
- UI prévoit 2 niveaux d'actions: blocage versement + blocage missions
- Blocage missions (livreurs seulement) n'est pas implémenté
- Pas de distinction claire entre "bloquer versement" vs "suspendre missions"
- Champ `missionsSuspended` existe côté type mais pas d'action

**Solution requise:**
- Endpoint: POST /api/admin/livreurs/:userId/suspend (bloquer nouvelles missions)
- Endpoint: POST /api/admin/livreurs/:userId/unsuspend
- Backend: Flag `missionsSuspended` dans user table
- Logique métier: Livreur suspendu ne reçoit plus de nouvelles commandes mais peut finir celles en cours
- UI: Bouton conditionnel (livreurs uniquement) + tooltip explicatif

---

#### 6. Paiements Ledger - Blocage versements enseignes ET livreurs
**Status:** ⚠️ Partiel (UI prévue mais endpoints disabled)
**Impact:** Impossible de retenir un versement en cas de litige/investigation
**Détail:**
- Boutons "Bloquer/Débloquer" présents mais disabled (endpoints manquants)
- Pas de distinction entre blocage temporaire (enquête) vs blocage permanent (sanction)
- Pas d'expiration automatique du blocage
- Pas de notification au partenaire

**Solution requise:**
- Endpoint: POST /api/admin/ledger/:entryId/block
- Endpoint: POST /api/admin/ledger/:entryId/unblock
- Backend: Champ `blockedUntil` (date expiration) + `blockMotif`
- Logique: Après expiration, déblocage automatique OU alerte admin
- UI: Modal avec motif + durée optionnelle (7j/30j/indéfini)

---

#### 7. Paiements Payouts - Workflow batch versements absent
**Status:** ❌ Manquant (100% mock)
**Impact:** Impossible de verser les partenaires, flux financier bloqué
**Détail:**
- Onglet Payouts entièrement en mock
- Bouton "Préparer batch" désactivé
- Pas de workflow: sélection → validation → envoi Wave/OM → confirmation
- Pas de réconciliation (vérifier si versement Wave effectué)

**Solution requise:**
- Endpoint: GET /api/admin/payouts (liste filtrée)
- Endpoint: POST /api/admin/payouts/prepare (créer batch de versements)
- Endpoint: POST /api/admin/payouts/:id/send (déclencher Wave/OM API)
- UI: Checkbox sélection multiple → Bouton "Préparer batch"
- UI: Modal récapitulatif (nb bénéficiaires, montant total, frais) + confirmation
- Intégration: Wave Money API + Orange Money API
- Backend: Transaction atomique (rollback si 1 échec), webhook Wave pour confirmation

---

#### 8. Cash Deposits - Validation dépôts livreurs absente
**Status:** ❌ Manquant (100% mock)
**Impact:** Suivi cash impossible, risque de détournement
**Détail:**
- Onglet Cash Deposits en mock
- Livreurs collectent du cash mais aucun suivi admin
- Pas de workflow: livreur déclare dépôt → admin confirme → solde mis à jour
- Pas de photo justificatif dépôt

**Solution requise:**
- Endpoint: GET /api/admin/cash-deposits
- Endpoint: POST /api/admin/cash-deposits/:id/confirm
- Workflow: Livreur déclare via app mobile (montant + photo) → Admin valide → Comptabilité
- UI: Table avec photo, boutons Confirmer/Rejeter
- Backend: Si rejet → relancer livreur, logger raison

---

### P1 - Pilotage et analytics (Importantes mais pas bloquantes)

#### 9. Dashboard - KPIs et graphiques absents
**Status:** ❌ Manquant (page vide/skeleton)
**Impact:** Aucune visibilité sur l'activité globale
**Détail:**
- DashboardPage affiche des placeholders
- Pas de CA journalier/hebdomadaire/mensuel
- Pas de graphique évolution commandes
- Pas d'alertes (ex: baisse 20% CA vs semaine dernière)
- Pas de comparaison période N vs N-1

**Solution requise:**
- Endpoint: GET /api/admin/dashboard/overview (KPIs agrégés)
- Endpoint: GET /api/admin/dashboard/revenue-chart (données graphique)
- Endpoint: GET /api/admin/dashboard/orders-distribution (statuts)
- UI: 6 cartes KPIs (CA, Commandes, Utilisateurs actifs, Commandes en attente, Croissance CA, Croissance commandes)
- UI: Line chart CA (Chart.js ou Recharts)
- UI: Pie chart distribution commandes par statut
- Backend: Calculs avec cache Redis (TTL 5-10 min), refresh automatique

---

#### 10. Statistiques détaillées par entité absentes
**Status:** ⚠️ Partiel (détails basiques uniquement)
**Impact:** Impossible d'analyser la performance individuelle
**Détail:**
- Détails utilisateur: pas de stats commandes, CA total, panier moyen
- Détails enseigne: pas de stats produits, commandes, CA, note moyenne
- Détails livreur: pas de stats livraisons, distance totale, note moyenne, taux réussite
- Pas de graphiques temporels (évolution CA enseigne, nb livraisons livreur)

**Solution requise:**
- Endpoint: GET /api/admin/users/:id/stats
- Endpoint: GET /api/admin/enseignes/:id/stats
- Endpoint: GET /api/admin/livreurs/:id/stats
- UI: Section "Statistiques" dans chaque drawer détails
- KPIs: Nb commandes, CA total, Panier moyen, Dernière activité, Note moyenne
- Graphique: Évolution temporelle (7j, 30j, 90j)

---

#### 11. Communication Support - Messagerie incomplète
**Status:** ❌ Manquant (100% mock)
**Impact:** Support client impossible, tickets perdus
**Détail:**
- Onglet Support entièrement en mock
- Pas de vraie conversation avec utilisateur
- Pas de SLA (temps réponse max)
- Pas de tags/catégories (technique, livraison, paiement)
- Pas d'assignation ticket à un admin spécifique
- Pas d'historique ancien (résolu/fermé)

**Solution requise:**
- Endpoint: GET /api/admin/support/conversations (avec filtres)
- Endpoint: GET /api/admin/support/conversations/:id/messages
- Endpoint: POST /api/admin/support/conversations/:id/messages
- Endpoint: PATCH /api/admin/support/conversations/:id/status
- UI: Liste conversations (gauche) + détail (droite) style split-view
- UI: Filtres: statut, priorité, catégorie, admin assigné
- UI: Indicateur SLA (rouge si > 2h sans réponse)
- Backend: Notifications Pusher/WebSocket pour temps réel
- Backend: Auto-close tickets inactifs > 7j

---

#### 12. Notifications Broadcast - Historique et ciblage absents
**Status:** ⚠️ Partiel (formulaire envoi uniquement)
**Impact:** Impossible de suivre les notifications envoyées, pas de ciblage fin
**Détail:**
- Formulaire envoi existe mais endpoints mock
- Pas d'historique détaillé (qui a reçu, qui a lu)
- Ciblage grossier (ALL, CLIENTS, ENSEIGNES, LIVREURS)
- Pas de ciblage géographique (zone Dakar Centre, Plateau)
- Pas de ciblage comportemental (clients inactifs > 30j)
- Pas de templates réutilisables
- Pas de test envoi (envoyer à 1 seul user pour tester)

**Solution requise:**
- Endpoint: POST /api/admin/notifications/broadcast
- Endpoint: GET /api/admin/notifications/broadcast (historique)
- Endpoint: GET /api/admin/notifications/templates (CRUD templates)
- UI: Historique table avec colonnes (titre, audience, envoyés, lus, cliqués, date)
- UI: Filtres ciblage avancés (zone géo, statut user, dernier ordre < X jours)
- UI: Bouton "Envoyer test" avant broadcast complet
- Backend: Queue (Bull/BullMQ) pour envoi asynchrone
- Backend: Tracking ouverture (pixel invisible ou webhook)

---

#### 13. Alertes système - Tout en mock
**Status:** ❌ Manquant (100% mock)
**Impact:** Aucune détection proactive des incidents
**Détail:**
- AlertesPage entièrement mock
- Pas de génération automatique alertes (ex: commande bloquée > 1h, paiement échoué 3x, livreur inactif)
- Pas de règles configurables (si X alors créer alerte)
- Pas d'escalade automatique (si alerte non traitée > 24h, notifier manager)
- Pas d'intégration Slack/Email pour alertes critiques

**Solution requise:**
- Endpoint: GET /api/admin/alerts (liste avec filtres)
- Endpoint: GET /api/admin/alerts/:id (détail avec notes)
- Endpoint: PATCH /api/admin/alerts/:id/resolve
- Endpoint: POST /api/admin/alerts/:id/notes
- Backend: Système de rules engine (ex: Commande status=PENDING && createdAt < now-1h → Alerte WARNING)
- Backend: Cron jobs (vérifier règles toutes les 5-10 min)
- Backend: Webhooks Slack pour alertes CRITICAL
- UI: Filtres par severity, status, type entité
- UI: Drawer détails avec notes chronologiques + bouton Résoudre

---

#### 14. Trésorerie - Tableau de bord financier absent
**Status:** ❌ Manquant (page vide)
**Impact:** Aucune visibilité sur la santé financière
**Détail:**
- TreasuryPage est vide
- Pas de solde global plateforme
- Pas de distinction solde disponible vs bloqué
- Pas d'historique mouvements (encaissements, versements, frais)
- Pas de prévisionnel (versements à venir dans 7j)
- Pas de rapprochement bancaire

**Solution requise:**
- Endpoint: GET /api/admin/treasury/overview
- Endpoint: GET /api/admin/treasury/movements (historique)
- UI: KPIs (Solde total, Disponible, Bloqué, À verser, Frais cumulés)
- UI: Graphique évolution solde (30j)
- UI: Table mouvements avec filtres (type: IN/OUT, période, montant min/max)
- Backend: Calculs à partir des transactions réelles (éviter désync)
- Backend: Réconciliation quotidienne (comparer solde calculé vs solde Wave/OM)

---

### P2 - Améliorations confort (Nice-to-have)

#### 15. Gestion catégories produits
**Status:** ⚠️ Partiel (lecture seule)
**Impact:** Faible (workaround: gestion manuelle DB)
**Détail:**
- Onglet "Catégories" dans CataloguePage existe
- Affichage liste catégories mais pas de CRUD
- Pas de hiérarchie (catégorie parent/enfant)
- Catégories custom enseignes mock

**Solution requise (P2):**
- Endpoints: POST/PATCH/DELETE /api/admin/categories
- UI: Boutons Ajouter/Modifier/Supprimer
- UI: Tree view pour hiérarchie
- Validation: Empêcher suppression si produits liés

---

#### 16. Suppression produits
**Status:** ❌ Manquant
**Impact:** Faible (workaround: désactivation)
**Détail:**
- Bouton Supprimer dans CataloguePage disabled
- Soft delete recommandé (éviter hard delete)

**Solution requise (P2):**
- Endpoint: DELETE /api/admin/produits/:id (soft delete)
- Backend: `deletedAt` timestamp, exclure des listes par défaut
- UI: Modal confirmation "Êtes-vous sûr ?"

---

## B. GAPS UX (Expérience utilisateur)

### P0 - Cohérence critique

#### 17. Incohérence filtres entre pages
**Status:** ⚠️ Partiel
**Impact:** Expérience dégradée, courbe apprentissage élevée
**Détail:**
- Certaines pages: filtres modernes (chips + reset) → Enseignes, Catalogue, Communication, Alertes
- Autres pages: filtres basiques (inputs natifs) → Utilisateurs, Commandes, Livraisons, Paiements
- Pas de SearchInput réutilisable partout
- Pas de Select stylisé partout (mix select natif + Select component)

**Solution requise:**
- Créer SearchInput component (avec debounce intégré)
- Créer/Améliorer Select component moderne (ChevronDown icon, focus ring)
- Appliquer partout (UsersPage, CommandesPage, LivraisonsPage, PaiementsPage)
- Pattern uniforme: FilterBar > SegmentedControl status > Chips + Reset

---

#### 18. États vides non traités partout
**Status:** ⚠️ Partiel
**Impact:** UX confuse (utilisateur ne sait pas si erreur ou vide)
**Détail:**
- Certaines pages: états vides avec icône + message → Catalogue, Alertes
- Autres pages: "No data" ou rien → Commandes, Livraisons
- Pas de distinction entre:
  - Aucune donnée (ex: 0 commandes)
  - Filtres ne retournent rien (ex: recherche "xyz" → 0 résultat)
  - Erreur backend (ex: 500)

**Solution requise:**
- Component EmptyState réutilisable (icon, title, description, action button)
- Variantes:
  - `type="no-data"`: "Aucune commande pour l'instant"
  - `type="no-results"`: "Aucun résultat pour 'xyz'. Essayez de modifier vos filtres."
  - `type="error"`: "Erreur lors du chargement. Réessayer"
- Appliquer partout

---

#### 19. Loading states incohérents
**Status:** ⚠️ Partiel
**Impact:** UX saccadée, pas de feedback visuel
**Détail:**
- Certaines pages: LoadingSpinner centralisé
- Autres pages: rien (écran blanc pendant chargement)
- Pas de skeleton screens (préférable au spinner pour listes)
- Pas de loading inline pour actions (ex: bouton "Bloquer" → spinner + disabled)

**Solution requise:**
- Component SkeletonTable pour listes
- Component SkeletonCard pour cartes
- Spinner inline pour boutons (remplacer texte par spinner pendant action)
- Loader global (barre en haut) pour navigation entre pages

---

#### 20. Feedback actions utilisateur absent
**Status:** ⚠️ Partiel
**Impact:** Utilisateur ne sait pas si action réussie/échouée
**Détail:**
- Certaines actions: pas de toast/notification
- Ex: "Enseigne bloquée" → aucun feedback visuel
- Ex: "Commande annulée" → modal se ferme mais rien
- Erreurs backend: parfois affichées dans console seulement

**Solution requise:**
- Toast notification (Sonner, React-Toastify)
- Variantes: success, error, warning, info
- Auto-dismiss après 3-5s
- Actions critiques: toast + modal confirmation
- Toutes erreurs backend → toast error avec message explicite

---

### P1 - Améliorations importantes

#### 21. Pagination non uniforme
**Status:** ⚠️ Partiel
**Impact:** UX confuse
**Détail:**
- DataTable component existe mais utilisé différemment selon pages
- Certaines pages: pagination en bas
- Autres pages: pas de pagination (tout chargé)
- Pas de sélection "Items par page" (10/20/50/100)
- Pas de "Aller à la page X"

**Solution requise:**
- Pagination component standardisé
- Props: total, page, limit, onPageChange, onLimitChange
- UI: < Précédent | 1 2 3 ... 10 | Suivant > + Dropdown "20 par page"
- Afficher "1-20 sur 456 résultats"

---

#### 22. Responsive mobile absent
**Status:** ❌ Manquant
**Impact:** Impossible d'utiliser admin sur mobile/tablette
**Détail:**
- Admin desktop-only
- Sidebar fixe (masque contenu sur mobile)
- Tables overflow sur mobile
- Filtres non adaptés tactile

**Solution requise (P2 si admin desktop uniquement):**
- Sidebar collapsible (hamburger menu)
- Tables → Cards sur mobile
- Filtres → Drawer bottom sheet sur mobile
- Touch-friendly buttons (min 44x44px)

---

#### 23. Recherche globale absente
**Status:** ❌ Manquant
**Impact:** Productivité réduite
**Détail:**
- Pas de recherche globale (Cmd+K style Algolia)
- Admin doit naviguer page par page pour trouver
- Ex: chercher commande #12345 → aller manuellement /commandes + filtrer

**Solution requise (P2):**
- Barre recherche globale (Cmd+K ou Ctrl+K)
- Recherche multi-entités (utilisateurs, enseignes, commandes, produits)
- Résultats groupés par type
- Navigation directe au clic

---

## C. GAPS SÉCURITÉ & CONFORMITÉ

### P0 - Critiques

#### 24. Pas de RBAC (Role-Based Access Control)
**Status:** ❌ Manquant
**Impact:** CRITIQUE - Tous les admins ont accès à tout
**Détail:**
- Un seul rôle "ADMIN"
- Pas de distinction: superadmin, support, finance, operations
- Support client pourrait potentiellement débloquer paiements (risque)
- Finance pourrait bloquer utilisateurs (hors périmètre)

**Solution requise:**
- Roles:
  - SUPER_ADMIN: Accès total
  - FINANCE: Paiements, Trésorerie, Payouts, Ledger (pas Users/Enseignes)
  - SUPPORT: Communication, Alertes, Commandes lecture seule (pas actions finance)
  - OPERATIONS: Commandes, Livraisons, Enseignes (pas Paiements)
- Backend: Middleware checkRole(['FINANCE', 'SUPER_ADMIN'])
- Frontend: Masquer boutons/pages selon rôle (+ vérif backend)
- UI: Indicateur rôle dans header admin

---

#### 25. Audit log absent
**Status:** ❌ Manquant
**Impact:** CRITIQUE - Aucune traçabilité actions sensibles
**Détail:**
- Aucun historique de qui a fait quoi
- Ex: Qui a bloqué l'enseigne X ?
- Ex: Qui a annulé la commande Y ?
- Impossible d'enquêter incident ou litige

**Solution requise:**
- Table `admin_actions_log`:
  ```sql
  id, admin_id, action, entity_type, entity_id, details (JSON), ip_address, user_agent, created_at
  ```
- Logger toutes actions sensibles:
  - Blocage/déblocage user/enseigne
  - Annulation commande
  - Remboursement
  - Versement payout
  - Modification données critiques
- UI: Page /audit-log (SUPER_ADMIN uniquement)
- Filtres: admin, action, entité, date
- Export CSV pour compliance

---

#### 26. Pas de confirmation double pour actions critiques
**Status:** ⚠️ Partiel
**Impact:** Risque erreur humaine
**Détail:**
- Certaines actions: modal confirmation simple
- Actions financières (payout, refund): devraient nécessiter 2FA ou confirmation email
- Pas de "Êtes-vous VRAIMENT sûr ?" pour actions irréversibles

**Solution requise:**
- Actions P0 (refund, payout, block définitif): Double confirmation
  - Modal 1: "Êtes-vous sûr ?"
  - Modal 2: "Tapez CONFIRMER pour valider"
- Actions P1: 2FA OTP (email ou SMS)
- Backend: Rate limit 5 actions sensibles/minute/admin

---

#### 27. Données sensibles exposées en clair
**Status:** ⚠️ À vérifier
**Impact:** Risque RGPD / fuite données
**Détail:**
- Détails utilisateur: email, téléphone affichés en clair
- Pas de masquage partiel (ex: +221 77 123 **45, em***@example.com)
- Pas de logs accès données sensibles

**Solution requise:**
- Masquage téléphone/email par défaut
- Bouton "Afficher" (logger qui consulte)
- Backend: Hash logs accès données

---

### P1 - Importantes

#### 28. Pas de gestion sessions admin
**Status:** ⚠️ Partiel
**Impact:** Risque sécurité si admin oublie logout
**Détail:**
- Token JWT localStorage (pas d'expiration forcée)
- Pas de logout automatique après X min inactivité
- Pas de "Déconnecter toutes sessions" si vol token

**Solution requise:**
- Expiration token JWT: 8h
- Refresh token: 7j
- Middleware: auto-logout après 30 min inactivité (détection lastActivity frontend)
- Backend: Table `admin_sessions`, endpoint DELETE /api/admin/sessions (logout all)

---

#### 29. Pas de changelog admin
**Status:** ❌ Manquant
**Impact:** Admins ne savent pas quoi de neuf
**Détail:**
- Nouvelles features déployées sans notification
- Admins découvrent par hasard

**Solution requise (P2):**
- Modal "Quoi de neuf ?" au premier login après update
- Page /changelog avec version history

---

## D. GAPS TECHNIQUES

### P0 - Architecture

#### 30. Pas de centralisation types API
**Status:** ⚠️ Partiel
**Impact:** Duplication code, incohérence types
**Détail:**
- Types définis dans chaque page (User, Commande, Enseigne)
- Duplication entre src/types/index.ts et types inline pages
- Risque désync si backend change response shape

**Solution requise:**
- Centraliser TOUS les types dans src/types/
- Subdiviser: types/user.ts, types/commande.ts, types/enseigne.ts, types/paiement.ts
- Générer automatiquement depuis OpenAPI (si backend Swagger) → @openapitools/openapi-generator-cli
- Single source of truth

---

#### 31. Pagination non standardisée
**Status:** ⚠️ Partiel
**Impact:** Bugs, code fragile
**Détail:**
- Backend renvoie tantôt {data, total}, tantôt {items, total}, tantôt {results, count}
- Frontend doit gérer plusieurs formats
- Type PaginatedResponse existe mais pas respecté partout

**Solution requise:**
- Backend: IMPOSER format unique:
  ```json
  {
    "items": T[],
    "total": number,
    "page": number,
    "limit": number,
    "totalPages": number
  }
  ```
- Frontend: Type strict PaginatedResponse<T>
- Supprimer toutes les variations

---

#### 32. Gestion erreurs API non standardisée
**Status:** ⚠️ Partiel
**Impact:** UX confuse, messages d'erreur illisibles
**Détail:**
- Backend renvoie tantôt {message}, tantôt {error}, tantôt {errors: []}
- Messages parfois techniques ("ValidationError: field X failed constraint Y")
- Pas de codes erreur métier (ERR_ENSEIGNE_BLOCKED, ERR_INSUFFICIENT_FUNDS)

**Solution requise:**
- Backend: Format unique:
  ```json
  {
    "error": "VALIDATION_ERROR",
    "message": "Les données fournies sont invalides",
    "details": [
      { "field": "email", "message": "Email déjà utilisé" }
    ],
    "statusCode": 400
  }
  ```
- Frontend: Interceptor Axios pour formatter
- Mapping codes erreur → messages user-friendly
- Toast error automatique

---

#### 33. Pas de retry automatique requêtes échouées
**Status:** ❌ Manquant
**Impact:** UX dégradée si réseau instable
**Détail:**
- Requête échoue (timeout, 500) → erreur immédiate
- Utilisateur doit refresh manuellement
- Pas de retry avec backoff exponentiel

**Solution requise:**
- React Query: option `retry: 3` pour GET
- Option `retry: 0` pour POST/PATCH/DELETE (éviter double soumission)
- UI: Bouton "Réessayer" si erreur

---

#### 34. Pas de cache intelligent
**Status:** ⚠️ Partiel
**Impact:** Performances, UX lente
**Détail:**
- React Query utilisé mais cache non optimisé
- Ex: Liste enseignes rechargée à chaque navigation /enseignes
- Pas de stale-while-revalidate
- Pas de prefetch (ex: prefetch détails au hover card)

**Solution requise:**
- React Query: `staleTime: 5min` pour données peu changeantes
- `cacheTime: 30min`
- Prefetch: onMouseEnter cards
- Invalidation intelligente (ex: mutation enseigne → invalider `['enseignes']` + `['enseigne', id]`)

---

### P1 - Optimisations

#### 35. Bundle size élevé
**Status:** ⚠️ ~585 KB gzipped
**Impact:** Temps chargement initial lent
**Détail:**
- Pas de code splitting
- Toutes pages chargées dès le départ
- Lucide-react: tous les icons importés (tree-shaking partiel)
- Date-fns: locale FR importée globalement

**Solution requise:**
- Lazy load pages: `const DashboardPage = lazy(() => import('./pages/DashboardPage'))`
- Vite build.rollupOptions.output.manualChunks
- Lucide-react: import { Icon } from 'lucide-react/dist/esm/icons/icon-name'
- Date-fns: import { format } from 'date-fns/format' (pas default import)
- Target: < 400 KB gzipped

---

#### 36. Pas de monitoring erreurs frontend
**Status:** ❌ Manquant
**Impact:** Bugs en production non détectés
**Détail:**
- Erreurs JS → console uniquement
- Admin ne les voit pas
- Impossible de débugger si user signale bug

**Solution requise:**
- Sentry ou LogRocket
- Capturer:
  - Erreurs JS (try/catch global)
  - Erreurs React (ErrorBoundary)
  - Requêtes API échouées
  - User session replay (LogRocket)
- Alertes Slack si erreur critique

---

#### 37. Pas de tests
**Status:** ❌ Manquant
**Impact:** Risque régression, refactoring difficile
**Détail:**
- 0 test unitaire
- 0 test intégration
- 0 test E2E
- Modifications = prier pour ne rien casser

**Solution requise (P2):**
- Vitest: tests unitaires components
- React Testing Library: tests intégration
- Playwright: tests E2E parcours critiques (login, créer commande, bloquer enseigne)
- CI: bloquer merge si tests fail

---

## E. PRIORITISATION GLOBALE

### Sprint 1-2 (Urgent - 2 semaines)
**Focus: Rendre admin opérationnel**
1. Actions utilisateurs (toggle-active, toggle-block)
2. Vérification enseignes
3. Assignation/annulation commandes
4. RBAC basique (3 rôles)
5. Audit log
6. Confirmation double actions critiques

### Sprint 3-4 (Important - 2 semaines)
**Focus: Paiements & Livraisons**
1. Workflow Payouts complet
2. Ledger blocage versements
3. Cash Deposits validation
4. Réassignation livraisons
5. Dashboard KPIs

### Sprint 5-6 (Pilotage - 2 semaines)
**Focus: Support & Analytics**
1. Communication Support messagerie
2. Notifications broadcast + historique
3. Alertes système
4. Trésorerie dashboard
5. Stats détaillées entités

### Sprint 7+ (Confort - ongoing)
**Focus: UX & Optimisations**
1. SearchInput/Select partout
2. États vides uniformes
3. Toasts notifications
4. Code splitting
5. Tests E2E

---

## F. CHECKLIST AVANT MISE EN PRODUCTION

### Fonctionnel
- [ ] Tous endpoints P0 implémentés
- [ ] Workflows critiques testés (onboarding enseigne, payout, support)
- [ ] Actions réversibles (soft delete, undo)

### Sécurité
- [ ] RBAC configuré et testé
- [ ] Audit log actif
- [ ] 2FA pour actions financières
- [ ] Rate limiting endpoints sensibles
- [ ] Masquage données sensibles

### UX
- [ ] Toutes pages: états vides + loading + erreurs
- [ ] Toasts notifications actions
- [ ] Filtres uniformes (SearchInput + Select partout)
- [ ] Responsive mobile (si requis)

### Technique
- [ ] Types API centralisés
- [ ] Erreurs standardisées
- [ ] Cache React Query optimisé
- [ ] Bundle < 400 KB gzipped
- [ ] Sentry configuré
- [ ] Tests E2E parcours critiques

### Documentation
- [ ] README avec setup instructions
- [ ] ADMIN_API_AUDIT.md à jour
- [ ] Changelog première version
- [ ] Guide utilisateur admin (PDF/wiki)

---

**Dernière mise à jour:** 2026-01-12
**Contributeurs:** Claude Code Analysis
**Status:** Version 1.0 - Audit complet
