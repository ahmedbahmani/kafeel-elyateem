# Documentation Technique d'Architecture & Maintenance
# جمعية كافل اليتيم الخيرية — Système de Gestion Déconnecté (Offline)

## 1. Vue d'Ensemble de l'Architecture
Le système est un **monolithe modulaire** conçu pour fonctionner de manière autonome sur un poste de travail **Windows 10 ou Windows 11**, sans dépendance à Internet, sans cloud et sans base de données client-serveur complexe.

```mermaid
flowchart TD
    subgraph Desktop Layer [Couche Bureau Windows]
        Launcher["تشغيل_التطبيق.bat / run_app.bat"]
        NativeRun["تشغيل_سطح_المكتب.bat (NativePHP Electron 40)"]
    end

    subgraph Application Core [Noyau Applicatif]
        PHP["PHP 8.3.36 CLI Runtime"]
        Laravel["Laravel 11.57.1 Framework"]
        Filament["Filament Admin Panel v3.3 (Livewire 3 + Tailwind CSS)"]
    end

    subgraph Offline Services [Services Métiers Hors-Ligne]
        FinServ["FinancialService (Calculs centimes stricts)"]
        PdfServ["PdfService (mPDF 8.3 Pure PHP RTL)"]
        TafqeetServ["TafqeetService (Conversion chiffres en lettres arabes)"]
        RefServ["ReferenceNumberService (Séquenceurs atomiques)"]
        BakServ["BackupService (SQLite VACUUM INTO + ZIP)"]
    end

    subgraph Storage [Persistance Locale des Données]
        SQLite[("database.sqlite (WAL Mode + Foreign Keys ON)")]
        Documents["storage/app/documents/ (Fichiers numérisés)"]
        Backups["storage/app/backups/ (Archives de restauration)"]
    end

    Launcher --> PHP
    NativeRun --> PHP
    PHP --> Laravel
    Laravel --> Filament
    Filament --> FinServ & PdfServ & TafqeetServ & RefServ & BakServ
    FinServ & RefServ & BakServ --> SQLite
    BakServ --> Documents
    BakServ --> Backups
```

---

## 2. Piles Technologiques et Versions Épinglées
- **Système d'Exploitation Cible** : Windows 10 (versions avec support de sécurité prolongé) et Windows 11 64-bit.
- **Moteur d'Exécution PHP** : PHP 8.3.36 (Extensions actives : `pdo_sqlite`, `sqlite3`, `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `zip`, `bcmath`).
- **Framework Web** : Laravel 11.57.1.
- **Interface Administrative & UI** : Filament Admin v3.3.57, Livewire v3.5, Tailwind CSS. Tous les assets (`filament.js`, styles, icônes) sont publiés localement dans `public/js/filament` et `public/css/filament`.
- **Moteur de Base de Données** : SQLite 3. Journalisation `WAL` (Write-Ahead Logging) pour des performances d'écriture concurrentes optimales et zéro verrouillage inutile.
- **Génération PDF Hors-Ligne** : `mPDF 8.3` via `carlos-meneses/laravel-mpdf`. Support natif du script arabe bidirectionnel RTL et de la mise en page vectorielle sans aucun recours à des services en ligne.
- **Traitement Monétaire** : Stockage exclusif en **centimes entiers** (`1 DZD = 100 centimes`, champ de type `INTEGER` ou `BIGINT`) pour éliminer tout risque d'erreur d'arrondi à virgule flottante.

---

## 3. Schéma Relationnel et Intégrité Référentielle

### A. Paramètres & Audit
- `settings` : Clé-valeur pour le paramétrage officiel de l'association (nom, agrément, logo, coordonnées, préfixes de reçus).
- `audit_logs` : Journal d'audit immuable enregistrant chaque création, mise à jour ou suppression (`user_id`, `event`, `auditable_type`, `old_values`, `new_values`, `ip_address`).
- `backup_logs` : Historique des sauvegardes générées et restaurées avec statut, taille et chemin physique.

### B. Bénéficiaires & Familles
- `families` : Foyer de rattachement (`family_code`, statut social, type d'habitat, situation financière).
- `guardians` : Tuteurs légaux (mères, oncles, grands-parents) avec contact téléphonique principal et numéro de carte d'identité.
- `orphans` : Dossier individuel de l'orphelin (`reference_number`, date de naissance, niveau scolaire, santé, statut de parrainage).
- `social_assessments` : Enquêtes sociales périodiques avec cotation de priorité, besoins urgents et dates de suivi.

### C. Parrains & Engagements
- `sponsors` : Profils des parrains (`sponsor_code`, particulier ou société, coordonnées).
- `sponsorships` : Conventions de parrainage reliant un parrain à un orphelin (`commitment_amount`, périodicité : mensuelle/trimestrielle/annuelle).
- `sponsorship_payments` : Enregistrement des flux financiers réels perçus (`receipt_number`, montant en centimes, date, statut de validation ou annulation).

### D. Dons & Trésorerie
- `donors` : Donateurs identifiés ou anonymes (`donor_code`).
- `donations` : Enregistrement unitaire des dons (`donation_code`, `receipt_number`, montants en espèces, virement, ou estimation de dons en nature, type de fonds restreint ou libre).
- `donation_allocations` : Ventilation comptable interne des dons affectés à des projets spécifiques.

### E. Dépenses & Décaissements
- `expense_categories` : Nomenclature des dépenses (kistas mensuelles, cartables scolaires, colis alimentaires, fonctionnement).
- `expenses` : Bons de sortie de fonds (`expense_code`, bénéficiaire/fournisseur, pièces justificatives, statut).

### F. Documents Numérisés
- `documents` : Gestion polymorphique des pièces jointes scannées (certificats de décès, fiches familiales, ordonnances, conventions) stockées hors-ligne dans `storage/app/documents/`.

---

## 4. Politique Financière et Gestion des Annulations
Conformément aux normes d'audit :
1. **Aucune suppression matérielle de flux financiers confirmés** : Tout reçu erroné fait l'objet d'un statut `cancelled` ou `reversed` avec justification obligatoire (`cancellation_reason`).
2. **Déduction immédiate du solde net** : La méthode `FinancialService::getSummary()` filtre rigoureusement les enregistrements `where('status', 'confirmed')`, garantissant que les montants annulés sont immédiatement soustraits de la trésorerie nette active.
3. **Séparation étanche des dons et des parrainages** : Les versements de parrainages (`sponsorship_payments`) et les dons libres (`donations`) disposent de séquenceurs et de tables distinctes pour éviter tout double comptage.

---

## 5. Stratégie de Sauvegarde Locale
- **Mécanisme Atomique** : Utilisation de l'instruction SQLite `VACUUM INTO 'fichier_destination'` qui crée un instantané cohérent de la base de données sans interrompre les lectures en cours.
- **Compression Globale** : La classe `BackupService` génère une archive ZIP horodatée contenant à la fois `database.sqlite` et le sous-dossier complet `documents/`.
- **Filet de Sécurité lors de la Restauration** : Toute tentative de restauration prend automatiquement un cliché de secours (`safety_YYYY-MM-DD_HH-mm-ss.sqlite`) de la base existante avant l'écrasement.

---

## 6. Guide d'Exécution des Tests Automatisés
La suite de tests automatisée valide la conformité du système :
```bash
# Lancement de la suite de tests Pest / PHPUnit
php artisan test
```
**Résultats obtenus : 15 tests passés avec succès (57 assertions) :**
- `Tests\Feature\ProofOfConceptTest` : Validation du driver SQLite, des pragmas de clés étrangères, de la persistance multi-sessions et de la génération mPDF RTL.
- `Tests\Feature\BeneficiaryTest` : Cycle de vie Famille -> Tuteur -> Orphelin -> Enquête sociale et accès aux pages Filament.
- `Tests\Feature\FinancialTest` : Exactitude du stockage en centimes, numérotation séquentielle et détection des doublons de reçus, cycle de vie des paiements et recalcul dynamique du solde net après annulation.
- `Tests\Feature\BackupTest` : Création physique de l'archive ZIP, vérification de son intégrité et accès à la console d'administration.
