# API de gestion de stock

API REST développée avec **Laravel 13** et **SQLite** pour gérer les stocks de plusieurs magasins.

## 1. Présentation du projet

Cette API permet de gérer les stocks par magasin, de suivre les entrées et sorties d'articles et de conserver un historique détaillé des opérations.

Elle prend en charge trois opérations principales :

- **Approvisionnement** : ajout d'une quantité d'articles au stock d'un magasin.
- **Vente** : retrait d'une quantité du stock par un vendeur autorisé.
- **Transfert** : déplacement d'une quantité d'articles d'un magasin vers un autre.

L'API intègre également la consultation des stocks, le suivi des mouvements et la gestion des seuils d'alerte.

## 2. Technologies utilisées

- PHP 8.5
- Laravel 13
- SQLite
- Laravel Sanctum (installé pour une éventuelle authentification)
- PHPUnit
- EchoAPI pour les tests des endpoints HTTP

## 3. Fonctionnalités

### Gestion des magasins
- Enregistrement des magasins.
- Association des vendeurs et des stocks aux magasins.

### Gestion des vendeurs
- Association d'un vendeur à un magasin.
- Vérification de l'appartenance du vendeur au magasin lors d'une vente.
- Gestion du statut actif ou inactif.

### Gestion des articles
- Identification des articles par SKU.
- Gestion du nom, de la description et du prix.

### Gestion des stocks
- Suivi des quantités par magasin et par article.
- Consultation paginée des stocks.
- Filtrage par magasin, article et niveau de stock.

### Gestion des opérations
- Approvisionnement.
- Vente.
- Transfert entre magasins.
- Conservation de l'historique des opérations et des mouvements.

### Gestion des seuils d'alerte
- Définition d'un seuil minimal par article et par magasin.
- Identification des stocks faibles.

### Fiabilité et cohérence
- Transactions pour garantir la cohérence des opérations.
- Vérification de la disponibilité du stock avant une vente ou un transfert.
- Protection contre les ventes et transferts simultanés entraînant un stock négatif.
- Historique des mouvements conservé en base de données.

## 4. Installation du projet

### Prérequis

- PHP 8.4 ou supérieur
- Composer
- SQLite
- Git

### Cloner le dépôt

```bash
git clone URL_DU_DEPOT
cd gestion-de-stock
```

### Installer les dépendances

```bash
composer install
```

### Configurer l'environnement

```bash
cp .env.example .env
php artisan key:generate
```

Configurer ensuite la connexion SQLite dans le fichier `.env` :

```env
DB_CONNECTION=sqlite
```

Créer le fichier de base de données si nécessaire :

```bash
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
```

### Exécuter les migrations et les seeders

```bash
php artisan migrate --seed
```

### Démarrer le serveur

```bash
php artisan serve
```

L'API est alors accessible à l'adresse :

```text
http://127.0.0.1:8000/api/v1
```

## 5. Endpoints de l'API

Toutes les routes métier utilisent le préfixe `/api/v1`.

| Méthode | Endpoint | Description |
|---|---|---|
| POST | `/stock-operations/supply` | Approvisionner un stock |
| POST | `/stock-operations/sale` | Enregistrer une vente |
| POST | `/stock-operations/transfer` | Transférer du stock |
| GET | `/stocks` | Consulter les stocks |
| GET | `/stocks/low` | Consulter les stocks faibles |
| GET | `/stock-movements` | Consulter l'historique des mouvements |
| PUT | `/stock-thresholds` | Définir ou modifier un seuil d'alerte |

## 6. Exemples de requêtes

Les exemples suivants utilisent l'URL de base :

```text
http://127.0.0.1:8000/api/v1
```

### Approvisionnement

`POST /stock-operations/supply`

```json
{
    "store_id": 1,
    "article_id": 1,
    "quantity": 50,
    "reason": "Réapprovisionnement initial"
}
```

### Vente

`POST /stock-operations/sale`

```json
{
    "store_id": 1,
    "article_id": 1,
    "seller_id": 1,
    "quantity": 5,
    "reason": "Vente au comptoir"
}
```

### Transfert

`POST /stock-operations/transfer`

```json
{
    "source_store_id": 1,
    "destination_store_id": 2,
    "article_id": 1,
    "quantity": 10,
    "reason": "Rééquilibrage des stocks"
}
```

### Consultation des stocks

`GET /stocks`

Exemple avec filtres :

```text
/stocks?store_id=1&status=low&per_page=10
```

### Consultation des stocks faibles

`GET /stocks/low`

Exemple :

```text
/stocks/low?store_id=1
```

### Consultation des mouvements

`GET /stock-movements`

Exemple :

```text
/stock-movements?store_id=1&article_id=1&type=out
```

### Définition d'un seuil d'alerte

`PUT /stock-thresholds`

```json
{
    "store_id": 1,
    "article_id": 1,
    "threshold": 10
}
```

## 7. Tests

Pour exécuter l'ensemble des tests :

```bash
php artisan test
```

Les tests couvrent notamment :

- Les opérations d'approvisionnement, de vente et de transfert.
- Les règles métier et les validations.
- La gestion des seuils d'alerte.
- Les filtres et la pagination.
- Les endpoints HTTP.
- Les scénarios de concurrence.

## 8. Collection API

Une collection de requêtes HTTP est disponible pour tester les endpoints avec **EchoAPI**.

La collection contient les requêtes d'approvisionnement, de vente, de transfert, de consultation des stocks, de consultation des mouvements et de gestion des seuils.

L'URL de base utilisée pour les tests locaux est :

```text
http://127.0.0.1:8000/api/v1
```

## 9. Structure du projet

Les principaux dossiers concernés par la logique métier sont :

```text
app/
├── Enums/
├── Http/
│   ├── Controllers/
│   └── Requests/
├── Models/
└── Services/

database/
├── factories/
├── migrations/
└── seeders/

routes/
└── api.php

tests/
├── Concurrency/
└── Feature/
```

## 10. Règles métier importantes

- Un stock est propre à un magasin et à un article.
- Un vendeur ne peut effectuer une vente que dans son propre magasin.
- Un vendeur inactif ne peut pas effectuer de vente.
- Une vente ou un transfert ne peut pas dépasser le stock disponible.
- Un transfert génère deux mouvements : une sortie dans le magasin source et une entrée dans le magasin destinataire.
- Chaque mouvement conserve la quantité déplacée et le stock restant après l'opération.
- Les quantités des mouvements doivent être strictement positives.
- Les opérations sont exécutées dans des transactions afin de préserver la cohérence des données.

## Mes choix

Plusieurs décisions de conception ont été prises pour garantir la cohérence des données et faciliter la maintenance de l'API.

- **Architecture en couches :** séparation des modèles, Form Requests, contrôleurs et services. Les contrôleurs gèrent les requêtes HTTP tandis que les services centralisent les règles métier.
- **Transactions de base de données :** les opérations d'approvisionnement, de vente et de transfert sont exécutées dans des transactions afin d'éviter les mises à jour partielles.
- **Gestion de la concurrence :** utilisation de transactions SQLite en mode `IMMEDIATE` et de décréments conditionnels pour éviter les ventes ou transferts dépassant le stock disponible.
- **Traçabilité :** chaque opération possède un identifiant UUID et génère un ou plusieurs mouvements permettant de conserver l'historique des entrées et sorties.
- **Transfert entre magasins :** un transfert est représenté par une seule opération et deux mouvements : une sortie du magasin source et une entrée dans le magasin destinataire.
- **Seuils d'alerte individualisés :** chaque association magasin/article possède son propre seuil de stock faible.
- **Prix :** les prix des articles sont stockés en unités monétaires minimales (centimes USD) pour éviter les imprécisions liées aux nombres décimaux.


## Limites

Certaines fonctionnalités n'ont pas été intégrées dans cette première version :

- **Authentification et autorisations :** Laravel Sanctum est installé, mais les routes métier ne sont pas encore protégées par une authentification. Une gestion des rôles et permissions des vendeurs et administrateurs reste à développer.
- **Consultation des opérations :** le service de consultation des opérations existe, mais son endpoint HTTP `GET /stock-operations` n'est pas encore exposé.
- **Notifications :** les stocks faibles peuvent être consultés via l'API, mais aucun système de notification automatique n'est mis en place.
- **Base de données :** le projet utilise SQLite. Pour un déploiement en production avec plusieurs utilisateurs simultanés, une étude et des adaptations seraient nécessaires pour utiliser un SGBD comme PostgreSQL ou MySQL.
- **Déploiement :** l'API est conçue pour fonctionner en environnement local ; son déploiement sur un serveur de production n'a pas été réalisé.

Avec davantage de temps, les prochaines améliorations porteraient notamment sur l'authentification, la gestion des rôles, les notifications de stock faible, l'exposition de l'historique des opérations et le déploiement en production.

---

