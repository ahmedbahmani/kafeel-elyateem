# دليل المستخدم — جمعية كافل اليتيم الخيرية
# Guide d'Utilisation du Système de Gestion Hors-Ligne

Ce guide explique les opérations quotidiennes de l'application dans un langage simple et pratique. Il utilise les intitulés exacts en arabe (**بين قوسين خط عريض**) tels qu'ils s'affichent sur votre écran.

---

## 1. Démarrage de l'Application | تشغيل التطبيق

### Méthode 1 : Lancement Rapide (Recommandé)
1. Double-cliquez sur le fichier **`تشغيل_التطبيق.bat`** (ou **`run_app.bat`**) situé à la racine du dossier de l'application.
2. Votre navigateur web par défaut s'ouvrira automatiquement à l'adresse sécurisée locale :
   ```
   http://127.0.0.1:8008/admin
   ```
3. Connectez-vous avec vos identifiants administrateur :
   - **البريد الإلكتروني (Email)** : `admin@kafil-elyateem.dz`
   - **كلمة المرور (Mot de passe)** : `password`

### Méthode 2 : Lancement en Fenêtre de Bureau Autonome (NativePHP)
- Double-cliquez sur **`تشغيل_سطح_المكتب.bat`** (ou **`run_desktop.bat`**).
- Une fenêtre logicielle dédiée Windows s'ouvre, indépendante du navigateur.

> [!NOTE]
> L'application fonctionne à **100% hors-ligne**. Vous n'avez besoin d'aucune connexion internet ni d'aucun abonnement cloud.

---

## 2. Procédures Opérationnelles Quotidiennes | العمليات اليومية

### Procédure A : Enregistrer une Nouvelle Famille et ses Orphelins | تسجيل عائلة جديدة وأيتامها
1. Dans le menu latéral droit, cliquez sur **العائلات (Familles)** puis sur le bouton **إضافة عائلة جديدة**.
2. Remplissez les données de la famille :
   - **اسم العائلة** (ex. : عائلة المرحوم أحمد بلقاسم).
   - **الولاية والبلدية** (ex. : الجزائر - باب الوادي).
   - **العنوان الكامل** et **رقم الهاتف**.
   - **نوع السكن** (كراء، ملك، بيت عائلي، سكن هش) et **الوضعية المالية**.
3. Cliquez sur **إنشاء (Créer)**.
4. Rendez-vous dans **أولياء وأوصياء الأيتام (Tuteurs)** pour enregistrer la mère ou le tuteur légal, puis cochez **الولي الأساسي (Tuteur principal)**.
5. Allez dans **سجل الأيتام (Orphelins)** et cliquez sur **تسجيل يتيم جديد** :
   - Sélectionnez la famille et le tuteur.
   - Saisissez le prénom, nom, date de naissance, genre, niveau scolaire et état de santé.
   - Cliquez sur **إنشاء**.
6. **Impression de la carte d'orphelin** : Dans la liste des orphelins, cliquez sur l'icône **طباعة بطاقة اليتيم (PDF)** pour générer et imprimer sa fiche cartonnée avec mise en page arabe RTL impeccable.

---

### Procédure B : Enregistrer un Don et Générer un Reçu | تسجيل تبرع وإصدار سند قبض
1. Dans le menu, cliquez sur **التبرعات والمساهمات (Dons)** puis **تسجيل تبرع جديد**.
2. Sélectionnez le donateur ou créez-en un nouveau dans **سجل المتبرعين (Donateurs)**. Si le donateur souhaite rester anonyme, cochez **فاعل خير (Anonyme)**.
3. Remplissez les détails :
   - **نوع التبرع** : نقدي (Espèces), تحويل بنكي (Virement), صك بريدي (Chèque CCP), ou عيني (En nature).
   - **المبلغ بالدينار الجزائري** (ex. : دج `25000,00`).
   - **تخصيص الصندوق** : عام (Fonds général non restreint) ou مقيد لغرض محدد (Fonds affecté : قفة رمضان، كسوة العيد، علاج، إلخ).
4. Cliquez sur **إنشاء**. Un numéro séquentiel unique est attribué automatiquement (ex. : `REC-DON-2026-0001`).
5. Cliquez sur **طباعة سند القبض (Imprimer le reçu)** : le document officiel PDF est immédiatement généré avec :
   - Le montant en chiffres et **en toutes lettres arabes (التفقيط الشرعي)** (ex. : *خمسة وعشرون ألف دينار جزائري تماماً لا غير*).
   - La signature et le cachet de l'association.

---

### Procédure C : Mettre en Place une Parrainage | إنشاء كفالة جديدة
1. Allez dans **الكفلاء والمحسنون (Parrains / Sponsors)** et enregistrez le parrain (Particulier ou Société).
2. Rendez-vous dans **عقود واتفاقيات الكفالة (Contrats de parrainage)** puis cliquez sur **إنشاء اتفاقية كفالة**.
3. Liez le parrain à l'orphelin sélectionné.
4. Définissez l'engagement :
   - **مبلغ الالتزام بالدينار** (ex. : دج `6000,00` شهرياً).
   - **دورية السداد** : شهري (Mensuel), فصلي (Trimestriel), ou سنوي (Annuel).
   - **تاريخ بداية الكفالة**.
5. Cliquez sur **إنشاء**. Vous pouvez imprimer la convention officielle via **طباعة اتفاقية الكفالة (PDF)**.

---

### Procédure D : Enregistrer le Versement d'une Mensualité de Parrainage | تسجيل دفع الكفالة
1. Cliquez sur **سجل مدفوعات الكفالات (Paiements des parrainages)** puis **تسجيل دفعة كفالة**.
2. Choisissez le contrat de parrainage concerné. Le parrain et le montant prévu sont automatiquement chargés.
3. Spécifiez le mode de paiement et la période couverte.
4. Cliquez sur **إنشاء** puis sur **طباعة وصل الدفع (Reçu de versement)** pour remettre l'attestation au parrain.

---

### Procédure E : Enregistrer une Dépense | تسجيل المصاريف والمدفوعات
1. Allez dans **المصاريف والنفقات (Dépenses)** puis **تسجيل نفقة جديدة**.
2. Sélectionnez le code de dépense dans **أقسام وبنود المصاريف** (ex. : كفالات نقدية، طرود غذائية، أدوات مدرسية، صيانة ومصاريف تسيير).
3. Saisissez :
   - **الجهة المستفيدة / المورد** (Bénéficiaire / Fournisseur).
   - **المبلغ بالدينار الجزائري**.
   - **رقم الوصل أو الفاتورة المرفقة**.
4. Cliquez sur **إنشاء**. Imprimez si besoin le **سند صرف نفقة (Bon de décaissement)**.

---

### Procédure F : Consulter le Bilan Financier | الملخص المالي العام
1. Dans le menu latéral, cliquez sur **الملخص المالي والتقارير**.
2. Vous visualisez instantanément :
   - **مجموع التبرعات العامة المقبوضة** (Total des dons perçus).
   - **مجموع أموال الكفالات المقبوضة** (Total des versements de parrainage).
   - **إجمالي النفقات والمصاريف** (Total des dépenses décaissées).
   - **الرصيد الصافي المتاح في الصندوق** (Solde net disponible).
   - La ventilation des **أموال مقيدة (Fonds affectés)** versus **أموال غير مقيدة (Fonds libres)**.
3. Vous pouvez filtrer par dates (ce mois, cette année, ou intervalle personnalisé) et cliquer sur **طباعة الكشف المالي (PDF)** pour imprimer le rapport de trésorerie officiel pour le bureau de l'association.

---

### Procédure G : Sauvegarde et Restauration des Données | النسخ الاحتياطي
> [!IMPORTANT]
> Il est fortement conseillé de réaliser une sauvegarde hebdomadaire sur une clé USB externe.

1. Allez dans **النسخ الاحتياطي والاسترجاع (Sauvegarde & Restauration)**.
2. Pour créer une sauvegarde :
   - Cliquez sur **إنشاء نسخة احتياطية فورية الآن**.
   - Le système génère une archive `.zip` complète contenant la base de données SQLite et tous les documents numérisés.
   - Cliquez sur **تحميل الأرشيف (Télécharger)** pour copier le fichier sur votre clé USB ou disque de secours.
3. Pour restaurer des données antérieures :
   - Sélectionnez un fichier de sauvegarde présent ou importé.
   - Cliquez sur **استرجاع (Restaurer)**.
   - Le système prend automatiquement un instantané de sécurité préalable de la base courante avant d'appliquer l'ancienne sauvegarde.

---

## 3. Dépannage et Questions Fréquentes | حل المشكلات الشائعة

| Problème rencontré | Cause possible | Solution pratique |
| :--- | :--- | :--- |
| La page web ne s'ouvre pas après avoir cliqué sur le script. | Le serveur local prend quelques secondes à démarrer. | Actualisez la page dans votre navigateur (`F5`) ou vérifiez que la fenêtre noire de commande reste ouverte en arrière-plan. |
| Message d'erreur lors de l'enregistrement d'un reçu : "numéro en double". | Un numéro identique a déjà été attribué. | Le système génère automatiquement les numéros. Si vous saisissez manuellement, modifiez le suffixe numérique. |
| Les textes arabes dans les PDFs exportés sont-ils nets ? | Dépend de la police intégrée. | Le moteur intégré utilise **DejaVu Sans** avec mise en page bidirectionnelle RTL native. Aucune connexion internet n'est requise. |
| Comment transférer l'application sur un autre ordinateur Windows 10/11 ? | Déplacement de poste. | Copiez simplement le dossier complet de l'application et lancez `تشغيل_التطبيق.bat`. Toutes les données se trouvent dans `storage/app/` et `database/`. |
