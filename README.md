# API REST Laravel - Point of Sale (POS)

API REST complète pour un système de point de vente avec authentification JWT et synchronisation offline-first.

## 📋 Table des matières

- [Installation](#installation)
- [Configuration](#configuration)
- [Authentification](#authentification)
- [Endpoints](#endpoints)
  - [Authentification](#endpoints-authentification)
  - [Produits](#endpoints-produits)
  - [Ventes](#endpoints-ventes)
  - [Synchronisation](#endpoints-synchronisation)
- [Format de réponse](#format-de-réponse)
- [Codes d'erreur](#codes-derreur)
- [Synchronisation Offline-First](#synchronisation-offline-first)
- [Architecture](#architecture)

## 🚀 Installation

### Prérequis

- PHP >= 8.2
- Composer
- MySQL/PostgreSQL/SQLite
- Laravel >= 11

### Étapes

1. **Cloner le projet**
```bash
git clone <repository-url>
cd pos
```

2. **Installer les dépendances**
```bash
composer install
```

3. **Configurer l'environnement**
```bash
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

4. **Configurer la base de données**
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pos_db
DB_USERNAME=root
DB_PASSWORD=
```

5. **Exécuter les migrations**
```bash
php artisan migrate
```

6. **Démarrer le serveur**
```bash
php artisan serve
```

L'API sera accessible sur `http://localhost:8000`

## ⚙️ Configuration

### Variables d'environnement importantes

```env
# JWT Configuration
JWT_SECRET=your-secret-key
JWT_TTL=60
JWT_REFRESH_TTL=20160

# CORS
CORS_ALLOWED_ORIGINS=*

# Application
APP_URL=http://localhost:8000
```

## 🔐 Authentification

L'API utilise JWT (JSON Web Tokens) pour l'authentification.

### Flux d'authentification

1. **Inscription** : `POST /api/v1/auth/register`
2. **Connexion** : `POST /api/v1/auth/login`
3. **Utiliser le token** : Ajouter dans le header `Authorization: Bearer {token}`

### Format du token

```
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...
```

## 📡 Endpoints

### Base URL

```
http://localhost:8000/api/v1
```

---

### Endpoints Authentification

#### 1. Inscription

**POST** `/auth/register`

**Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

**Réponse 201:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": {
      "id": "uuid",
      "name": "John Doe",
      "email": "john@example.com"
    }
  },
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

**Erreur 409 (Utilisateur existe déjà):**
```json
{
  "success": false,
  "message": "Cet utilisateur existe déjà",
  "errors": {
    "email": ["Un utilisateur avec cet email existe déjà dans le système."]
  },
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

#### 2. Connexion

**POST** `/auth/login`

**Body:**
```json
{
  "email": "john@example.com",
  "password": "password123"
}
```

**Réponse 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "token_type": "bearer",
    "expires_in": 3600,
    "user": {
      "id": "uuid",
      "name": "John Doe",
      "email": "john@example.com"
    }
  },
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

#### 3. Profil utilisateur

**GET** `/auth/me`

**Headers:**
```
Authorization: Bearer {token}
```

**Réponse 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "id": "uuid",
    "name": "John Doe",
    "email": "john@example.com"
  },
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

#### 4. Rafraîchir le token

**POST** `/auth/refresh`

**Headers:**
```
Authorization: Bearer {token}
```

#### 5. Déconnexion

**POST** `/auth/logout`

**Headers:**
```
Authorization: Bearer {token}
```

---

### Endpoints Produits

Tous les endpoints produits nécessitent une authentification.

#### 1. Lister les produits

**GET** `/products`

**Query Parameters:**
- `search` (optionnel) : Recherche par nom
- `per_page` (optionnel) : Nombre d'éléments par page (défaut: 15)

**Headers:**
```
Authorization: Bearer {token}
```

**Réponse 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "products": [
      {
        "id": "uuid",
        "name": "Produit 1",
        "price": 29.99,
        "stock": 100,
        "sync_at": "2024-01-01T12:00:00+00:00",
        "created_at": "2024-01-01T10:00:00+00:00",
        "updated_at": "2024-01-01T12:00:00+00:00"
      }
    ],
    "pagination": {
      "current_page": 1,
      "last_page": 5,
      "per_page": 15,
      "total": 75
    }
  },
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

#### 2. Créer un produit

**POST** `/products`

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Body:**
```json
{
  "name": "Nouveau Produit",
  "price": 49.99,
  "stock": 50
}
```

**Réponse 201:**
```json
{
  "success": true,
  "message": "Produit créé avec succès",
  "data": {
    "id": "uuid",
    "name": "Nouveau Produit",
    "price": 49.99,
    "stock": 50,
    "sync_at": "2024-01-01T12:00:00+00:00",
    "created_at": "2024-01-01T12:00:00+00:00",
    "updated_at": "2024-01-01T12:00:00+00:00"
  },
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

#### 3. Obtenir un produit

**GET** `/products/{id}`

**Headers:**
```
Authorization: Bearer {token}
```

**Réponse 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "id": "uuid",
    "name": "Produit 1",
    "price": 29.99,
    "stock": 100,
    "sync_at": "2024-01-01T12:00:00+00:00",
    "created_at": "2024-01-01T10:00:00+00:00",
    "updated_at": "2024-01-01T12:00:00+00:00"
  },
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

#### 4. Mettre à jour un produit

**PUT** `/products/{id}`

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Body:**
```json
{
  "name": "Produit Modifié",
  "price": 39.99,
  "stock": 75
}
```

**Réponse 200:**
```json
{
  "success": true,
  "message": "Produit mis à jour avec succès",
  "data": {
    "id": "uuid",
    "name": "Produit Modifié",
    "price": 39.99,
    "stock": 75,
    "sync_at": "2024-01-01T12:30:00+00:00",
    "created_at": "2024-01-01T10:00:00+00:00",
    "updated_at": "2024-01-01T12:30:00+00:00"
  },
  "meta": {
    "timestamp": "2024-01-01T12:30:00+00:00"
  }
}
```

#### 5. Supprimer un produit

**DELETE** `/products/{id}`

**Headers:**
```
Authorization: Bearer {token}
```

**Réponse 200:**
```json
{
  "success": true,
  "message": "Produit supprimé avec succès",
  "data": [],
  "meta": {
    "timestamp": "2024-01-01T12:30:00+00:00"
  }
}
```

---

### Endpoints Ventes

Tous les endpoints ventes nécessitent une authentification.

#### 1. Lister les ventes

**GET** `/sales`

**Query Parameters:**
- `status` (optionnel) : Filtrer par statut (draft, completed, cancelled)
- `client_id` (optionnel) : Filtrer par client
- `per_page` (optionnel) : Nombre d'éléments par page (défaut: 15)

**Headers:**
```
Authorization: Bearer {token}
```

**Réponse 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "sales": [
      {
        "id": "uuid",
        "user_id": "uuid",
        "client_id": "CLIENT-001",
        "total": 149.97,
        "status": "completed",
        "status_label": "Terminée",
        "items": [
          {
            "id": "uuid",
            "sale_id": "uuid",
            "product_id": "uuid",
            "quantity": 3,
            "price": 49.99,
            "product": {
              "id": "uuid",
              "name": "Produit 1",
              "price": 49.99,
              "stock": 97
            }
          }
        ],
        "sync_at": "2024-01-01T12:00:00+00:00",
        "created_at": "2024-01-01T11:00:00+00:00",
        "updated_at": "2024-01-01T12:00:00+00:00"
      }
    ],
    "pagination": {
      "current_page": 1,
      "last_page": 3,
      "per_page": 15,
      "total": 42
    }
  },
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

#### 2. Créer une vente

**POST** `/sales`

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Body:**
```json
{
  "client_id": "CLIENT-001",
  "status": "completed",
  "items": [
    {
      "product_id": "uuid-product-1",
      "quantity": 2
    },
    {
      "product_id": "uuid-product-2",
      "quantity": 1
    }
  ]
}
```

**Réponse 201:**
```json
{
  "success": true,
  "message": "Vente créée avec succès",
  "data": {
    "id": "uuid",
    "user_id": "uuid",
    "client_id": "CLIENT-001",
    "total": 149.97,
    "status": "completed",
    "status_label": "Terminée",
    "items": [
      {
        "id": "uuid",
        "sale_id": "uuid",
        "product_id": "uuid-product-1",
        "quantity": 2,
        "price": 49.99,
        "product": {
          "id": "uuid-product-1",
          "name": "Produit 1",
          "price": 49.99
        }
      }
    ],
    "sync_at": "2024-01-01T12:00:00+00:00",
    "created_at": "2024-01-01T12:00:00+00:00",
    "updated_at": "2024-01-01T12:00:00+00:00"
  },
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

**Erreur 400 (Stock insuffisant):**
```json
{
  "success": false,
  "message": "Stock insuffisant pour le produit Produit 1. Stock disponible: 5, demandé: 10",
  "errors": {},
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

#### 3. Obtenir une vente

**GET** `/sales/{id}`

**Headers:**
```
Authorization: Bearer {token}
```

#### 4. Mettre à jour une vente

**PUT** `/sales/{id}`

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Body:**
```json
{
  "status": "completed",
  "items": [
    {
      "product_id": "uuid-product-1",
      "quantity": 3
    }
  ]
}
```

**Note:** La mise à jour du statut de `draft` à `completed` décrémente automatiquement le stock. Le passage de `completed` à `draft` ou `cancelled` restaure le stock.

#### 5. Supprimer une vente

**DELETE** `/sales/{id}`

**Headers:**
```
Authorization: Bearer {token}
```

**Note:** Si la vente est `completed`, le stock est automatiquement restauré.

---

### Endpoints Synchronisation

#### Synchroniser les données

**POST** `/sync`

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Body:**
```json
{
  "device_id": "device-uuid-123",
  "last_sync_at": "2024-01-01T10:00:00Z",
  "data": {
    "products": [
      {
        "id": "uuid",
        "name": "Produit Modifié",
        "price": 39.99,
        "stock": 75,
        "sync_at": "2024-01-01T12:00:00Z"
      }
    ],
    "sales": [
      {
        "id": "uuid",
        "client_id": "CLIENT-001",
        "status": "completed",
        "total": 149.97,
        "sync_at": "2024-01-01T12:00:00Z",
        "items": [
          {
            "product_id": "uuid",
            "quantity": 2,
            "price": 49.99
          }
        ]
      }
    ]
  }
}
```

**Réponse 200:**
```json
{
  "success": true,
  "message": "Synchronisation réussie",
  "data": {
    "data": {
      "products": [
        {
          "id": "uuid",
          "name": "Produit Modifié",
          "price": 39.99,
          "stock": 75,
          "sync_at": "2024-01-01T12:30:00+00:00"
        }
      ],
      "sales": [
        {
          "id": "uuid",
          "client_id": "CLIENT-001",
          "status": "completed",
          "total": 149.97,
          "sync_at": "2024-01-01T12:30:00+00:00",
          "items": [...]
        }
      ]
    },
    "conflicts": [
      {
        "id": "uuid",
        "type": "product",
        "resolution": "server_wins"
      }
    ],
    "sync_at": "2024-01-01T12:30:00+00:00"
  },
  "meta": {
    "timestamp": "2024-01-01T12:30:00+00:00"
  }
}
```

**Logique de synchronisation:**
- **Upsert par UUID** : Les ressources sont créées ou mises à jour selon leur UUID
- **Résolution de conflits** : "Latest wins" - La version la plus récente (basée sur `sync_at`) est conservée
- **Isolation par utilisateur** : Chaque utilisateur ne voit que ses propres données

---

## 📤 Format de réponse

### Succès

```json
{
  "success": true,
  "message": "OK",
  "data": {},
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

### Erreur

```json
{
  "success": false,
  "message": "Error",
  "errors": {},
  "meta": {
    "timestamp": "2024-01-01T12:00:00+00:00"
  }
}
```

## 🚨 Codes d'erreur

| Code | Description |
|------|-------------|
| 200 | Succès |
| 201 | Créé avec succès |
| 400 | Requête invalide |
| 401 | Non authentifié |
| 403 | Accès interdit |
| 404 | Ressource non trouvée |
| 409 | Conflit (ex: utilisateur existe déjà) |
| 422 | Erreur de validation |
| 500 | Erreur serveur |

## 🔄 Synchronisation Offline-First

### Principe

L'API supporte la synchronisation offline-first pour permettre aux clients mobiles/web de fonctionner hors ligne.

### Caractéristiques

1. **UUID** : Toutes les ressources utilisent des UUID pour l'identification unique
2. **sync_at** : Timestamp de dernière synchronisation
3. **Résolution de conflits** : "Latest wins" basé sur `sync_at`
4. **Isolation** : Chaque utilisateur synchronise uniquement ses propres données

### Flux de synchronisation

1. Client enregistre les modifications localement avec UUID
2. Lors de la reconnexion, client envoie toutes les modifications depuis `last_sync_at`
3. Serveur compare les `sync_at` et résout les conflits
4. Serveur retourne les données mises à jour + conflits éventuels

### Exemple de synchronisation

```javascript
// Client envoie
{
  "device_id": "mobile-app-123",
  "last_sync_at": "2024-01-01T10:00:00Z",
  "data": {
    "products": [...],
    "sales": [...]
  }
}

// Serveur répond
{
  "data": {
    "products": [...], // Données serveur mises à jour
    "sales": [...]
  },
  "conflicts": [...], // Conflits résolus
  "sync_at": "2024-01-01T12:00:00Z"
}
```

## 🏗️ Architecture

### Structure du projet

```
app/
├── Enums/
│   └── SaleStatus.php
├── Helpers/
│   └── ApiResponse.php
├── Http/
│   ├── Controllers/
│   │   └── Api/V1/
│   │       ├── AuthController.php
│   │       ├── ProductController.php
│   │       ├── SaleController.php
│   │       └── SyncController.php
│   ├── Requests/
│   │   ├── Auth/
│   │   ├── StoreProductRequest.php
│   │   ├── UpdateProductRequest.php
│   │   ├── StoreSaleRequest.php
│   │   ├── UpdateSaleRequest.php
│   │   └── SyncRequest.php
│   └── Resources/
│       ├── ProductResource.php
│       ├── SaleResource.php
│       └── SaleItemResource.php
├── Models/
│   ├── User.php
│   ├── Product.php
│   ├── Sale.php
│   ├── SaleItem.php
│   └── SyncLog.php
├── Repositories/
│   ├── ProductRepository.php
│   └── SaleRepository.php
└── Services/
    ├── ProductService.php
    ├── SaleService.php
    └── SyncService.php
```

### Principes

- **Controllers fins** : Délèguent la logique aux Services
- **Services** : Contiennent la logique métier
- **Repositories** : Gèrent l'accès aux données
- **FormRequests** : Validation des données
- **Resources** : Formatage des réponses API

## 📝 Notes importantes

1. **Isolation des données** : Chaque utilisateur ne voit que ses propres produits et ventes
2. **Gestion du stock** : Le stock est automatiquement décrémenté lors de la création/complétion d'une vente
3. **Soft Delete** : Les produits et ventes sont soft-deleted (pas de suppression définitive)
4. **Transactions** : Les opérations critiques utilisent des transactions DB
5. **Validation stricte** : Toutes les données sont validées avant traitement

## 🔒 Sécurité

- Authentification JWT obligatoire pour toutes les routes protégées
- Validation stricte des entrées
- Isolation des données par utilisateur
- CORS configuré
- Protection CSRF (pour les routes web)

## 📞 Support

Pour toute question ou problème, veuillez ouvrir une issue sur le repository.

## 📄 License

MIT License
