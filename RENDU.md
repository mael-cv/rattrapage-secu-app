# RENDU.md - TP Sécurité OWASP - Municipal Library

## 📋 Informations Générales

- **Nom du projet** : Municipal Library - Sécurisation OWASP
- **Framework** : Symfony 7.0
- **Date** : Janvier 2026

---

## 1. 🔐 Authentification et Contrôle d'Accès

### Implémentation réalisée

L'authentification a été mise en place avec les composants de sécurité natifs de Symfony :

- **User Entity** : L'entité `User` implémente `UserInterface` et `PasswordAuthenticatedUserInterface`
- **Provider** : Configuration d'un provider basé sur l'entité User avec l'email comme identifiant
- **Form Login** : Formulaire de connexion avec protection CSRF intégrée
- **Logout** : Route de déconnexion configurée dans le firewall
- **Registration** : Formulaire d'inscription avec hachage sécurisé des mots de passe

### Configuration du firewall (security.yaml)

```yaml
firewalls:
    main:
        lazy: true
        provider: app_user_provider
        form_login:
            login_path: app_login
            check_path: app_login
            default_target_path: app_book_index
            enable_csrf: true
        logout:
            path: app_logout
            target: app_login
        remember_me:
            secret: '%kernel.secret%'
            lifetime: 259200 # 72 heures
```

### Contrôle d'accès

Les routes protégées sont définies dans `security.yaml` et via l'attribut `#[IsGranted]` dans les contrôleurs :

- Routes publiques : Consultation des livres et auteurs
- Routes protégées (ROLE_USER) : Création, modification, suppression
- L'attribut `#[IsGranted('ROLE_USER')]` est utilisé sur les méthodes `new`, `edit`, `delete`

---

## 2. 🍪 Limitation de Session et Cookie de Consentement

### Durée de session (72 heures maximum)

**Configuration dans `config/packages/framework.yaml`** :

```yaml
framework:
    session:
        gc_maxlifetime: 259200  # 72 heures en secondes
        cookie_lifetime: 259200
        cookie_secure: auto
        cookie_samesite: lax
        cookie_httponly: true
```

**Configuration Remember Me dans `security.yaml`** :

```yaml
remember_me:
    secret: '%kernel.secret%'
    lifetime: 259200 # 72 heures
```

### Cookie de Consentement

Le cookie de consentement est implémenté dans `templates/base.html.twig` :

- Une bannière s'affiche en bas de page si le cookie n'existe pas
- Au clic sur "Accepter", le cookie `cookie_consent=true` est créé avec une durée de 365 jours
- Le cookie utilise `SameSite=Lax` pour la sécurité

**📸 Screenshot à ajouter** : Capture d'écran montrant le cookie dans les DevTools du navigateur

---

## 3. 🛡️ Protection CSRF

### Vérification de la protection CSRF

La protection CSRF est activée dans `config/packages/framework.yaml` :

```yaml
framework:
    csrf_protection: true
```

### Points de protection CSRF

1. **Formulaires de connexion** : Token CSRF avec `csrf_token('authenticate')`
2. **Formulaires de suppression** : Token CSRF avec `csrf_token('delete' ~ entity.id)`
3. **Formulaires Symfony** : Protection CSRF automatique via le composant Form

**Exemple de vérification dans le contrôleur** :

```php
if ($this->isCsrfTokenValid('delete'.$book->getId(), $request->request->get('_token'))) {
    // Suppression autorisée
}
```

**📸 Screenshot à ajouter** : Capture d'écran montrant le token CSRF dans le formulaire de suppression

---

## 4. 🔍 Vulnérabilités des Dépendances

### Solution utilisée

**Commande Composer Audit** : `composer audit`

Cette commande native de Composer (depuis la version 2.4) analyse le fichier `composer.lock` et compare les versions installées avec la base de données des vulnérabilités connues.

### Vulnérabilités trouvées

L'audit a révélé **7 vulnérabilités** affectant 6 packages :

| Package | Sévérité | CVE | Description |
|---------|----------|-----|-------------|
| symfony/http-client | Low | CVE-2024-50342 | Énumération d'adresses internes via NoPrivateNetworkHttpClient |
| symfony/http-foundation | High | CVE-2025-64500 | Bypass d'autorisation via parsing incorrect de PATH_INFO |
| symfony/http-foundation | Low | CVE-2024-50345 | Open redirect via URLs nettoyées par le navigateur |
| symfony/process | High | CVE-2024-51736 | Détournement d'exécution de commandes sous Windows |
| symfony/runtime | Medium | CVE-2024-50340 | Possibilité de changer l'environnement via query string |
| symfony/security-http | High | CVE-2024-51996 | Bypass d'authentification via cookie RememberMe persisté |
| symfony/validator | Low | CVE-2024-50343 | Réponse incorrecte du validateur pour certaines entrées |

### Package abandonné

- `doctrine/cache` : Marqué comme abandonné, pas de remplacement suggéré

### Recommandation

Mettre à jour les dépendances Symfony vers les versions corrigées :

```bash
composer update symfony/*
```

---

## 5. 🎨 Autres Implémentations de Sécurité

### Content Security Policy (CSP) avec Nonces

Implémenté via `ContentSecurityPolicySubscriber.php` avec des nonces dynamiques pour une sécurité renforcée :

```
default-src 'self';
script-src 'self' https://trusted.cdn.com https://cdn.jsdelivr.net 'nonce-{dynamique}';
style-src 'self' https://cdn.jsdelivr.net 'nonce-{dynamique}';
img-src 'self' data:;
font-src 'self' https://cdn.jsdelivr.net;
connect-src 'self';
frame-ancestors 'self';
form-action 'self';
base-uri 'self';
```

**Avantage des nonces** : Plus sécurisé que `unsafe-inline` car seuls les scripts avec le bon nonce sont exécutés.

Une extension Twig `CspNonceExtension` permet d'utiliser `{{ csp_nonce() }}` dans les templates.

### Rate Limiting (Protection Brute-Force)

Implémenté via le composant `symfony/rate-limiter` :

- **Login** : Maximum 5 tentatives par 15 minutes par IP
- **Registration** : Maximum 3 inscriptions par heure par IP

Configuration dans `framework.yaml` :

```yaml
rate_limiter:
    login_limiter:
        policy: 'sliding_window'
        limit: 5
        interval: '15 minutes'
    registration_limiter:
        policy: 'sliding_window'
        limit: 3
        interval: '1 hour'
```

### Pages d'erreur personnalisées

Créées dans `templates/bundles/TwigBundle/Exception/` :
- `error401.html.twig` : Authentification requise
- `error403.html.twig` : Accès refusé
- `error404.html.twig` : Page non trouvée
- `error405.html.twig` : Méthode non autorisée

### Validation des entrées

Implémentée à 3 niveaux :

1. **Entités** : Contraintes Assert sur les propriétés (Book, Author, User)
2. **Formulaires** : Configuration des champs avec attributs HTML5 et messages d'aide
3. **Contrôleurs** : Validation explicite avec ValidatorInterface

### BONUS : Robustesse du mot de passe

Critères implémentés sur l'entité User :

- Minimum 12 caractères
- Au moins une majuscule
- Au moins une minuscule
- Au moins un chiffre
- Au moins un caractère spécial
- Vérification contre les mots de passe compromis (NotCompromisedPassword)

---

## 6. ⚠️ Difficultés Rencontrées et Solutions

### Difficulté 1 : Configuration du User Provider

**Problème** : Le provider par défaut était "users_in_memory" qui n'est pas adapté à une vraie application.

**Solution** : Configuration d'un provider basé sur l'entité User avec Doctrine.

### Difficulté 2 : Compatibilité des contraintes de validation

**Problème** : Le NotCompromisedPassword nécessite une connexion Internet pour vérifier les mots de passe.

**Solution** : Cette contrainte est optionnelle et peut être désactivée en environnement hors ligne.

### Difficulté 3 : CSP et ressources externes

**Problème** : Bootstrap est chargé depuis un CDN externe, ce qui nécessite d'autoriser cette source dans la CSP.

**Solution** : Ajout de `https://cdn.jsdelivr.net` dans les directives script-src, style-src et font-src.

---

## 7. 📚 Bilan des Acquis

### Sécurité des applications Web

Ce TP m'a permis d'approfondir ma compréhension des mécanismes de sécurité web :

1. **Authentification et Autorisation** : Différence entre identifier un utilisateur (authentification) et vérifier ses permissions (autorisation)

2. **Protection CSRF** : Importance des tokens pour protéger contre les requêtes forgées inter-sites

3. **Content Security Policy** : Comment limiter les sources de contenu pour prévenir les attaques XSS

4. **Gestion des sessions** : Bonnes pratiques (durée limitée, cookies sécurisés, HttpOnly)

5. **Validation des entrées** : Défense en profondeur avec validation côté client ET serveur

6. **Gestion des dépendances** : Importance de surveiller et mettre à jour les dépendances vulnérables

### Utilisation de Symfony pour la sécurité

Symfony offre des outils puissants et bien intégrés :

1. **Security Bundle** : Fournit tout le nécessaire pour l'authentification et l'autorisation
2. **CSRF Protection** : Intégrée nativement dans les formulaires
3. **Validator Component** : Contraintes déclaratives faciles à maintenir
4. **Event System** : Permet d'ajouter des en-têtes de sécurité via des Subscribers
5. **Password Hasher** : Gestion sécurisée et automatique du hachage des mots de passe

Les bonnes pratiques Symfony suivent naturellement les recommandations OWASP, ce qui facilite le développement d'applications sécurisées.

---

## 📸 Screenshots

### 1. Cookie de consentement
![Cookie Consent](screenshots/cookie_consent.png)
*DevTools → Application → Cookies montrant `cookie_consent=true` après acceptation*

### 2. Protection CSRF
![CSRF Token](screenshots/csrf_token.png)
*Formulaire de suppression avec token CSRF dans l'input hidden `_token`*

### 3. Session 72h
![Session Cookie](screenshots/session_cookie.png)
*Cookie de session PHPSESSID avec durée de vie configurée*

### 4. Headers CSP
![CSP Headers](screenshots/csp_headers.png)
*DevTools → Network → Headers montrant Content-Security-Policy avec nonce*

### 5. Pages d'erreur personnalisées
![Error 404](screenshots/error_404.png)
*Page d'erreur 404 personnalisée avec design Bootstrap*

### 6. Rate Limiting
![Rate Limit](screenshots/rate_limit.png)
*Message d'avertissement après trop de tentatives de connexion*

### 7. Validation des entrées
![Validation Errors](screenshots/validation_errors.png)
*Formulaire Book avec messages d'erreur de validation*

### 8. Authentification
![Login Page](screenshots/login_page.png)
*Page de connexion avec protection CSRF et Remember Me*

> **Instructions pour les screenshots** :
> 1. Créer un dossier `screenshots/` à la racine du projet
> 2. Prendre les captures avec les DevTools (F12)
> 3. Enregistrer les images avec les noms ci-dessus

---

## 📁 Structure des fichiers modifiés/créés

```
src/
├── Controller/
│   ├── AuthorController.php (modifié - validation + IsGranted)
│   ├── BookController.php (modifié - validation + IsGranted)
│   └── SecurityController.php (créé - login/logout/register + rate limiting)
├── Entity/
│   ├── Author.php (modifié - contraintes Assert)
│   ├── Book.php (modifié - contraintes Assert)
│   └── User.php (modifié - UserInterface + contraintes mot de passe)
├── EventSubscriber/
│   └── ContentSecurityPolicySubscriber.php (créé - CSP avec nonces)
├── Form/
│   ├── AuthorType.php (modifié - labels + help)
│   ├── BookType.php (modifié - labels + help)
│   └── RegistrationType.php (créé)
└── Twig/
    └── CspNonceExtension.php (créé - extension pour nonces CSP)

config/packages/
├── framework.yaml (modifié - session + csrf + rate_limiter)
└── security.yaml (modifié - firewall + access_control + remember_me)

templates/
├── base.html.twig (modifié - navigation + cookie banner + nonces)
├── bundles/TwigBundle/Exception/
│   ├── error401.html.twig (créé)
│   ├── error403.html.twig (créé)
│   ├── error404.html.twig (créé)
│   └── error405.html.twig (créé)
└── security/
    ├── login.html.twig (créé - avec rate limit warning)
    └── register.html.twig (créé)

screenshots/
├── cookie_consent.png
├── csrf_token.png
├── session_cookie.png
├── csp_headers.png
├── error_404.png
├── rate_limit.png
├── validation_errors.png
└── login_page.png
```
