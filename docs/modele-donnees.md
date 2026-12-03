# Keeptik — Définition du modèle de données (US « poser les relations »)

> Statut : proposition à valider avant la création des entités Symfony.
> Périmètre : `User`, `Foyer`, `MembreFoyer`, `Bien`, `Achat`, `LigneAchat`, `Document`, `Garantie`.
> Hors périmètre (US ultérieures) : `Organisation` / facturation B2B, `Logement`, journal d'entretien, alertes RappelConso, abonnement Stripe, estimation énergétique.

## 1. Schéma des relations

    USER { uuid id PK string email string password string prenom string nom jsonb roles }
    FOYER { uuid id PK string nom datetime archived_at }
    MEMBRE_FOYER { uuid id PK uuid foyer_id FK uuid user_id FK string role datetime created_at }
    BIEN { uuid id PK uuid foyer_id FK uuid ligne_achat_id FK uuid ajoute_par_id FK uuid proprietaire_id FK string nom string categorie string statut jsonb specifications datetime archived_at }
    ACHAT { uuid id PK uuid foyer_id FK uuid document_id FK uuid ajoute_par_id FK date date_achat int total_cents char devise datetime archived_at }
    LIGNE_ACHAT { uuid id PK uuid achat_id FK string libelle int quantite int prix_unitaire_cents int position }
    DOCUMENT { uuid id PK uuid foyer_id FK uuid depose_par_id FK string file_name string sha256 string mime_type int file_size string type jsonb ocr_raw_data datetime archived_at }
    GARANTIE { uuid id PK uuid bien_id FK uuid document_id FK string type date debut int duree_mois date fin datetime archived_at }
```

### Lecture du schéma

| Relation | Cardinalité | Sens métier |
|---|---|---|
| Foyer — MembreFoyer — User | N—N via `MembreFoyer` | Un utilisateur peut appartenir à plusieurs foyers, avec un rôle par foyer. |
| Foyer — Bien | 1—N | Tout bien appartient à un foyer. C'est ce lien qui porte les droits d'accès. |
| Bien → MembreFoyer (`ajoute_par`) | N—1 | Le membre qui a saisi le bien. |
| Bien → MembreFoyer (`proprietaire`) | N—1, facultatif | La personne à qui appartient le bien. Vide = bien commun du foyer. |
| Document — Achat | 1—N | Un même fichier peut justifier plusieurs achats (rare) ; un achat a au plus un justificatif. |
| Achat — LigneAchat | 1—N (min. 1) | Une facture peut contenir plusieurs produits. |
| LigneAchat — Bien | 1—N, facultatif | Une ligne de quantité 2 peut donner 2 biens ; une ligne peut ne jamais devenir un bien. |
| Bien — Garantie | 1—N | Plusieurs garanties par bien (légale, commerciale, extension, assurance). |
| Garantie → Document | N—1, facultatif | Preuve de la garantie (carte de garantie, contrat). |
| Bien — Document | N—N | Notices, photos, cartes de garantie rattachées à un ou plusieurs biens. |

## 2. Champs obligatoires et facultatifs

Légende : **O** = obligatoire, **F** = facultatif (nullable). Tous les identifiants sont des UUID v7.

### User
| Champ | Type | O/F | Règle |
|---|---|---|---|
| `email` | string(180) | O | Unique, normalisé en minuscules. |
| `password` | string | O | Haché, jamais en clair. |
| `prenom`, `nom` | string(100) | O | |
| `roles` | jsonb | O | Contient toujours `ROLE_USER`. |
| `created_at`, `updated_at` | datetime immutable | O | |

### Foyer
| Champ | Type | O/F | Règle |
|---|---|---|---|
| `nom` | string(150) | O | Ex. « Maison principale ». |
| `archived_at` | datetime immutable | F | Vide = actif. |
| `created_at` | datetime immutable | O | |

### MembreFoyer
| Champ | Type | O/F | Règle |
|---|---|---|---|
| `foyer`, `user` | FK | O | Unicité du couple (`foyer`, `user`). |
| `role` | enum `RoleMembre` | O | `ADMIN`, `MEMBRE`, `SIGNALEMENT`, `LECTURE`. |
| `created_at` | datetime immutable | O | |

Règle : un foyer a toujours au moins un `ADMIN`.

### Bien
| Champ | Type | O/F | Règle |
|---|---|---|---|
| `foyer` | FK | O | |
| `ajoute_par` | FK MembreFoyer | O à la création, nullable en base | Passe à `NULL` si le membre quitte le foyer (RGPD). |
| `proprietaire` | FK MembreFoyer | F | Vide = bien commun. |
| `ligne_achat` | FK LigneAchat | F | Vide si le bien n'a pas de facture (cadeau, héritage). |
| `nom` | string(150) | O | |
| `marque`, `modele`, `numero_serie` | string(100) | F | |
| `categorie` | enum `CategorieBien` | O | Défaut `AUTRE`. |
| `statut` | enum `StatutBien` | O | Défaut `ACTIF`. |
| `specifications` | jsonb | O | Défaut `{}` (puissance, classe énergie, IMEI, etc.). |
| `archived_at` | datetime immutable | F | |
| `created_at`, `updated_at` | datetime immutable | O | |

### Achat
| Champ | Type | O/F | Règle |
|---|---|---|---|
| `foyer` | FK | O | |
| `document` | FK Document | F | Un achat peut exister sans justificatif. |
| `ajoute_par` | FK MembreFoyer | F | `NULL` si le membre quitte le foyer. |
| `enseigne` | string(100) | F | |
| `numero_facture` | string(100) | F | |
| `date_achat` | date immutable | O | Pas dans le futur. |
| `total_cents` | integer | O | ≥ 0, en centimes. Issu du scan ou de l'import, **modifiable** par l'utilisateur. |
| `devise` | char(3) | O | ISO 4217, défaut `EUR`. |
| `archived_at` | datetime immutable | F | |
| `created_at` | datetime immutable | O | |

### LigneAchat
| Champ | Type | O/F | Règle |
|---|---|---|---|
| `achat` | FK | O | |
| `libelle` | string(255) | O | Libellé lu sur la facture. |
| `quantite` | integer | O | ≥ 1, défaut 1. |
| `prix_unitaire_cents` | integer | O | ≥ 0, en centimes. |
| `position` | integer | O | Ordre d'affichage sur la facture. |

### Document
| Champ | Type | O/F | Règle |
|---|---|---|---|
| `foyer` | FK | O | |
| `depose_par` | FK MembreFoyer | F | `NULL` si le membre quitte le foyer. |
| `file_name` | string(255) | O | Nom généré, jamais le nom fourni par l'utilisateur. |
| `original_name` | string(255) | O | Affichage uniquement. |
| `mime_type` | string(100) | O | `application/pdf`, `image/jpeg` ou `image/png`. |
| `file_size` | integer | O | En octets, ≤ 10 Mo. |
| `sha256` | char(64) | O | Unicité par foyer : empêche le doublon d'un même fichier. |
| `type` | enum `TypeDocument` | O | `FACTURE`, `TICKET`, `CARTE_GARANTIE`, `NOTICE`, `PHOTO`. |
| `ocr_raw_data` | jsonb | F | Réponse brute du fournisseur OCR. |
| `ocr_processed`, `ocr_validated` | boolean | O | Défaut `false`. |
| `archived_at` | datetime immutable | F | |
| `uploaded_at` | datetime immutable | O | |

### Garantie
| Champ | Type | O/F | Règle |
|---|---|---|---|
| `bien` | FK | O | |
| `type` | enum `TypeGarantie` | O | `LEGALE`, `COMMERCIALE`, `EXTENSION`, `ASSURANCE`. |
| `debut` | date immutable | O | Souvent la date d'achat. |
| `duree_mois` | smallint | O | 0 à 600. |
| `fin` | date immutable | O | Calculée : `debut` + `duree_mois`, jour ramené à la fin du mois si besoin. |
| `fournisseur`, `reference` | string(150) | F | |
| `document` | FK Document | F | Preuve de la garantie. |
| `archived_at` | datetime immutable | F | |
| `created_at` | datetime immutable | O | |

Un bien est « sous garantie » si au moins une de ses garanties non archivées a une `fin` ≥ aujourd'hui.

## 3. Montants exacts

- Tous les montants sont des **entiers en centimes** (`total_cents`, `prix_unitaire_cents`). Aucun `float` ni `decimal` PHP pour la monnaie.
- La devise est portée par l'`Achat` (`char(3)`, `EUR` par défaut). Toutes les lignes d'un achat partagent sa devise.
- Total d'une ligne = `quantite × prix_unitaire_cents`, calculé en entiers.
- `Achat.total_cents` est saisi (scan ou import) et corrigeable. S'il diffère de la somme des lignes, l'application affiche un avertissement sans bloquer (remises, frais de port).
- La conversion en euros n'existe que pour l'affichage (division entière et reste, sans flottant).

## 4. Archivage et suppression

### Archivage (suppression douce)
- `archived_at` existe sur `Foyer`, `Bien`, `Achat`, `Document` et `Garantie`.
- Un élément archivé disparaît des listes et des calculs, mais reste restaurable.
- Archiver un parent masque ses enfants sans les modifier : un `Foyer` archivé masque ses biens, un `Bien` archivé masque ses garanties.
- Un `Document` référencé par un `Achat` ou une `Garantie` ne peut pas être supprimé, seulement archivé.

### Suppression définitive

| On supprime | Effet en base | Effet applicatif |
|---|---|---|
| Un `Bien` | Supprime ses `Garantie` et ses liens `Bien`—`Document` (CASCADE). | Le `LigneAchat` et l'`Achat` restent. |
| Un `Achat` | Supprime ses `LigneAchat` (CASCADE). `Bien.ligne_achat` passe à `NULL`. | Les biens restent. |
| Un `Document` | Refusé s'il est référencé par un `Achat` ou une `Garantie` (RESTRICT). | Le fichier physique est supprimé quand la ligne l'est. |
| Un `Foyer` | Supprime ses membres, biens, achats, documents et leurs enfants (CASCADE). | Tous les fichiers physiques sont supprimés. |
| Un `User` (RGPD) | Supprime ses `MembreFoyer` (CASCADE). `ajoute_par`, `proprietaire` et `depose_par` passent à `NULL`. | Les foyers dont il est le seul membre sont supprimés. Si c'était le seul `ADMIN` d'un foyer partagé, un autre membre est promu ou la suppression est bloquée. |

## 5. Vérification du critère de fin

> Une facture contenant deux produits peut être représentée sans dupliquer le fichier original.

Exemple : facture PDF « Boulanger », 899,00 €, contenant un lave-linge et un four.

| Entité | Lignes | Contenu |
|---|---|---|
| `Document` | 1 | `facture-boulanger.pdf` (un seul fichier stocké, un seul `sha256`). |
| `Achat` | 1 | `total_cents = 89900`, `devise = EUR`, `document` → le PDF. |
| `LigneAchat` | 2 | Lave-linge : 1 × 64900 ; four : 1 × 25000. |
| `Bien` | 2 | Un par ligne, `ligne_achat` → sa ligne, `ajoute_par` = le membre connecté. |
| `Garantie` | 2 ou plus | Au moins une garantie légale de 24 mois par bien. |

Le fichier n'est stocké qu'une fois, et les deux biens remontent au même justificatif par `Bien → LigneAchat → Achat → Document`.

## 6. Checklist de l'US

- [x] Définir `User`, `Foyer` et `MembreFoyer`
- [x] Définir `Bien`, `Achat`, `LigneAchat`, `Document` et `Garantie`
- [x] Plusieurs produits sur une même facture (`Achat` 1—N `LigneAchat`)
- [x] Plusieurs garanties pour un même bien (`Bien` 1—N `Garantie`)
- [x] Distinguer le membre qui ajoute un bien de son propriétaire (`ajoute_par` ≠ `proprietaire`)
- [x] Définir les champs obligatoires et facultatifs (section 2)
- [x] Définir les règles d'archivage et de suppression (section 4)
- [x] Prévoir des montants exacts (section 3)
- [x] Produire le schéma des relations (section 1)
- [ ] Produire les premières migrations (après création des entités et `doctrine:schema:validate`)