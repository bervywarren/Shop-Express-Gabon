#  GUIDE D'INSTALLATION COMPLET - ShopExpress E-commerce

##  Structure des Dossiers
ecommerce/
│
├── admin/
│   ├── index.php                  Dashboard admin
│   ├── commandes.php              Gestion commandes
│   ├── produits.php               Gestion produits
│   ├── categories.php             Gestion catégories
│   ├── utilisateurs.php           Gestion utilisateurs
│   └── includes/
│       └── header.php             Header admin
│
├── includes/
│   ├── config.php                 Configuration BDD
│   ├── functions.php             Fonctions utilitaires
│   ├── header.php                 Header site public
│   └── footer.php                 Footer site public
│
├── css/
│   ├── style.css                  Styles site public
│   └── admin.css                  Styles admin
│
├── uploads/                       Dossier images produits
│   └── default.jpg                Image par défaut
│
├── index.php                      Page d'accueil
├── login.php                     Connexion
├── logout.php                    Déconnexion
├── register.php                   Inscription
├── produits.php                   Liste produits
├── details.php                    Détails produit
├── panier.php                     Panier
├── commande.php                   Checkout
├── confirmation.php               Confirmation commande
└── profiluser.php                 Profil utilisateur



##  IMAGES ET ARRIÈRE-PLANS

### Images de fond recommandées (téléchargement gratuit)

**Pour le Hero Section :**
- Unsplash : https://unsplash.com/s/photos/shopping
- Recherchez : "shopping", "ecommerce", "retail store"

**Images de produits par défaut :**
1. **Parfums** : https://unsplash.com/s/photos/perfume
2. **Vêtements** : https://unsplash.com/s/photos/clothing
3. **Cosmétiques** : https://unsplash.com/s/photos/cosmetics

### Créer l'image par défaut

Créez un fichier `uploads/default.jpg` (400x400px) avec :
- Fond dégradé violet/rose
- Icône  au centre
- Texte "Pas d'image disponible"

---

##  INSTALLATION PAS À PAS

### **Étape 1 : Préparer l'environnement**

1. Installez XAMPP/WAMP/MAMP
2. Démarrez Apache et MySQL
3. Créez le dossier : `C:/xampp/htdocs/ecommerce/`

### **Étape 2 : Créer la base de données**

1. Ouvrez phpMyAdmin : `http://localhost/phpmyadmin`
2. Créez une nouvelle base : `ecommerce_db`
3. Exécutez le script SQL complet ci-dessus

### **Étape 3 : Installer les fichiers**

Copiez tous les fichiers dans `C:/xampp/htdocs/ecommerce/` :

**Includes :**
- includes/config.php
- includes/functions.php
- includes/header.php
- includes/footer.php

**CSS :**
- css/style.css
- css/admin.css

**Pages publiques :**
- index.php
- login.php
- logout.php
- register.php
- produits.php
- details.php
- panier.php
- commande.php
- confirmation.php
- profiluser.php

**Pages admin :**
- admin/index.php
- admin/commandes.php
- admin/produits.php
- admin/categories.php
- admin/utilisateurs.php
- admin/includes/header.php

### **Étape 4 : Créer le dossier uploads**

```bash
mkdir uploads
chmod 777 uploads  # Sur Linux/Mac
```

Ou depuis Windows :
- Clic droit sur le dossier uploads
- Propriétés → Sécurité
- Donner les droits d'écriture

### **Étape 5 : Tester l'application**

1. **Page d'accueil :**
   ```
   http://localhost/ecommerce/
   ```

2. **Connexion admin :**
   ```
   http://localhost/ecommerce/login.php
   Email: admin@ecommerce.com
   Mot de passe: admin123
   ```

3. **Dashboard admin :**
   ```
   http://localhost/ecommerce/admin/
   ```

---

##  CHECKLIST DE VÉRIFICATION

### Configuration
- [ ] Base de données créée
- [ ] Tables créées avec les données de test
- [ ] Fichier config.php configuré
- [ ] Dossier uploads créé avec permissions

### Fichiers
- [ ] Tous les fichiers PHP copiés
- [ ] Fichiers CSS copiés
- [ ] Structure des dossiers correcte

### Tests
- [ ] Page d'accueil s'affiche
- [ ] Connexion admin fonctionne
- [ ] Dashboard admin accessible
- [ ] Ajout de produit fonctionne
- [ ] Panier fonctionne
- [ ] Passage de commande fonctionne

---

##  COMPTES DE TEST

| Rôle | Email | Mot de passe |
|------|-------|--------------|
| Admin | admin@ecommerce.com | admin123 |
| Livreur | livreur@ecommerce.com | livreur123 |
| Client | client@ecommerce.com | client123 |

---

##  PERSONNALISATION

### Changer les couleurs

Dans `css/style.css`, modifiez les variables :

```css
:root {
    --primary-color: #667eea;      /* Violet */
    --secondary-color: #764ba2;    /* Rose */
    --success-color: #10b981;      /* Vert */
    --danger-color: #ef4444;       /* Rouge */
}
```

### Changer le nom du site

Dans `includes/config.php` :

```php
define('SITE_NAME', 'ShopExpress Gabon');
define('SITE_URL', 'http://localhost/ecommerce');
```

---

##  DÉPANNAGE

### Erreur "Table doesn't exist"
→ Exécutez le script SQL complet

### Erreur "Call to undefined function"
→ Vérifiez que `functions.php` est bien inclus dans `config.php`

### Images ne s'affichent pas
→ Vérifiez les permissions du dossier `uploads/`

### Erreur de connexion à la BDD
→ Vérifiez les identifiants dans `config.php`

### Page blanche
→ Activez l'affichage des erreurs dans `php.ini` :
```ini
display_errors = On
error_reporting = E_ALL
```

---

##  SUPPORT

Pour toute question ou problème :
1. Vérifiez les logs d'erreur PHP
2. Consultez la console navigateur (F12)
3. Vérifiez que toutes les tables existent dans phpMyAdmin

---

##  FÉLICITATIONS !

Votre application e-commerce est maintenant installée et fonctionnelle ! 

**Prochaines étapes :**
- Ajoutez vos propres produits
- Personnalisez les couleurs et le logo
- Téléchargez de vraies images de produits
- Testez le processus de commande complet