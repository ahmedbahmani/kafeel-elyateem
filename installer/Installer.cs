using System;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.IO.Compression;
using System.Reflection;
using System.Threading;
using System.Windows.Forms;

namespace KafeelInstaller
{
    public class SetupForm : Form
    {
        private TextBox txtPath;
        private Button btnBrowse;
        private Button btnInstall;
        private ProgressBar progressBar;
        private Label lblStatus;
        private bool isInstalled = false;
        private string targetFolder;

        public SetupForm()
        {
            this.Text = "تثبيت جمعية كافل اليتيم الخيرية - Setup";
            this.Width = 580;
            this.Height = 400;
            this.FormBorderStyle = FormBorderStyle.FixedDialog;
            this.StartPosition = FormStartPosition.CenterScreen;
            this.MaximizeBox = false;
            this.MinimizeBox = true;
            this.BackColor = Color.White;

            // Default install path: C:\Kafeel_Elyateem
            string defaultDrive = Path.GetPathRoot(Environment.GetFolderPath(Environment.SpecialFolder.System));
            targetFolder = Path.Combine(defaultDrive, "Kafeel_Elyateem");

            // Top Header Panel
            Panel topPanel = new Panel();
            topPanel.Dock = DockStyle.Top;
            topPanel.Height = 85;
            topPanel.BackColor = Color.FromArgb(5, 150, 105); // Emerald-600
            this.Controls.Add(topPanel);

            Label lblTitle = new Label();
            lblTitle.Text = "جمعية كافل اليتيم الخيرية";
            lblTitle.Font = new Font("Segoe UI", 17, FontStyle.Bold);
            lblTitle.ForeColor = Color.White;
            lblTitle.Dock = DockStyle.Top;
            lblTitle.Height = 45;
            lblTitle.TextAlign = ContentAlignment.MiddleCenter;
            topPanel.Controls.Add(lblTitle);

            Label lblSub = new Label();
            lblSub.Text = "برنامج تثبيت النظام المكتبي الشامل (100% Offline) — Setup Wizard";
            lblSub.Font = new Font("Segoe UI", 9.5f, FontStyle.Regular);
            lblSub.ForeColor = Color.FromArgb(209, 250, 229);
            lblSub.Dock = DockStyle.Bottom;
            lblSub.Height = 32;
            lblSub.TextAlign = ContentAlignment.TopCenter;
            topPanel.Controls.Add(lblSub);

            // Main Body
            Panel bodyPanel = new Panel();
            bodyPanel.Dock = DockStyle.Fill;
            bodyPanel.Padding = new Padding(30, 20, 30, 20);
            this.Controls.Add(bodyPanel);

            Label lblDest = new Label();
            lblDest.Text = "مجلد التثبيت على هذا الجهاز (Dossier d'installation) :";
            lblDest.Font = new Font("Segoe UI", 9.5f, FontStyle.Bold);
            lblDest.ForeColor = Color.FromArgb(55, 65, 81);
            lblDest.Dock = DockStyle.Top;
            lblDest.Height = 25;
            bodyPanel.Controls.Add(lblDest);

            Panel pathPanel = new Panel();
            pathPanel.Dock = DockStyle.Top;
            pathPanel.Height = 35;
            bodyPanel.Controls.Add(pathPanel);

            btnBrowse = new Button();
            btnBrowse.Text = "تصفح...";
            btnBrowse.Font = new Font("Segoe UI", 9f);
            btnBrowse.Dock = DockStyle.Right;
            btnBrowse.Width = 80;
            btnBrowse.Click += (s, e) =>
            {
                using (FolderBrowserDialog fbd = new FolderBrowserDialog())
                {
                    fbd.SelectedPath = targetFolder;
                    if (fbd.ShowDialog() == DialogResult.OK)
                    {
                        txtPath.Text = fbd.SelectedPath;
                        targetFolder = fbd.SelectedPath;
                    }
                }
            };
            pathPanel.Controls.Add(btnBrowse);

            txtPath = new TextBox();
            txtPath.Text = targetFolder;
            txtPath.Font = new Font("Segoe UI", 10f);
            txtPath.Dock = DockStyle.Fill;
            txtPath.ReadOnly = true;
            pathPanel.Controls.Add(txtPath);

            // Spacer
            Panel spacer = new Panel();
            spacer.Dock = DockStyle.Top;
            spacer.Height = 25;
            bodyPanel.Controls.Add(spacer);

            lblStatus = new Label();
            lblStatus.Text = "جاهز للتثبيت. انقر على الزر في الأسفل للبدء.";
            lblStatus.Font = new Font("Segoe UI", 9.5f, FontStyle.Regular);
            lblStatus.ForeColor = Color.FromArgb(75, 85, 99);
            lblStatus.Dock = DockStyle.Top;
            lblStatus.Height = 28;
            bodyPanel.Controls.Add(lblStatus);

            progressBar = new ProgressBar();
            progressBar.Dock = DockStyle.Top;
            progressBar.Height = 22;
            progressBar.Style = ProgressBarStyle.Blocks;
            progressBar.Value = 0;
            bodyPanel.Controls.Add(progressBar);

            // Bottom Buttons Panel
            Panel bottomPanel = new Panel();
            bottomPanel.Dock = DockStyle.Bottom;
            bottomPanel.Height = 55;
            this.Controls.Add(bottomPanel);

            btnInstall = new Button();
            btnInstall.Text = "تثبيت الآن (Installer)";
            btnInstall.Font = new Font("Segoe UI", 10.5f, FontStyle.Bold);
            btnInstall.BackColor = Color.FromArgb(5, 150, 105);
            btnInstall.ForeColor = Color.White;
            btnInstall.FlatStyle = FlatStyle.Flat;
            btnInstall.FlatAppearance.BorderSize = 0;
            btnInstall.Width = 200;
            btnInstall.Height = 40;
            btnInstall.Left = (this.Width - btnInstall.Width) / 2;
            btnInstall.Top = 5;
            btnInstall.Click += BtnInstall_Click;
            bottomPanel.Controls.Add(btnInstall);
        }

        private void BtnInstall_Click(object sender, EventArgs e)
        {
            if (isInstalled)
            {
                // Launch the installed app
                string exePath = Path.Combine(targetFolder, "Kafeel_Elyateem.exe");
                if (File.Exists(exePath))
                {
                    Process.Start(new ProcessStartInfo
                    {
                        FileName = exePath,
                        WorkingDirectory = targetFolder
                    });
                }
                this.Close();
                return;
            }

            btnInstall.Enabled = false;
            btnBrowse.Enabled = false;
            progressBar.Style = ProgressBarStyle.Marquee;
            progressBar.MarqueeAnimationSpeed = 30;
            lblStatus.Text = "جاري استخراج وتثبيت ملفات النظام وقاعدة البيانات... يرجى الانتظار";

            Thread worker = new Thread(DoInstallation);
            worker.IsBackground = true;
            worker.Start();
        }

        private void DoInstallation()
        {
            try
            {
                if (!Directory.Exists(targetFolder))
                {
                    Directory.CreateDirectory(targetFolder);
                }

                // Extract embedded resource payload.zip
                Assembly asm = Assembly.GetExecutingAssembly();
                using (Stream resStream = asm.GetManifestResourceStream("AppPayload"))
                {
                    if (resStream == null)
                    {
                        throw new InvalidOperationException("لم يتم العثور على حزمة التثبيت المدمجة.");
                    }

                    using (ZipArchive archive = new ZipArchive(resStream, ZipArchiveMode.Read))
                    {
                        int total = archive.Entries.Count;
                        int count = 0;

                        foreach (ZipArchiveEntry entry in archive.Entries)
                        {
                            string destPath = Path.Combine(targetFolder, entry.FullName);

                            if (string.IsNullOrEmpty(entry.Name))
                            {
                                // Directory
                                Directory.CreateDirectory(destPath);
                            }
                            else
                            {
                                string parent = Path.GetDirectoryName(destPath);
                                if (!Directory.Exists(parent))
                                {
                                    Directory.CreateDirectory(parent);
                                }
                                entry.ExtractToFile(destPath, true);
                            }
                            count++;
                        }
                    }
                }

                // Create Desktop Shortcut via WScript.Shell
                CreateDesktopShortcut(targetFolder);

                this.Invoke((MethodInvoker)delegate
                {
                    progressBar.Style = ProgressBarStyle.Blocks;
                    progressBar.Value = 100;
                    lblStatus.Text = "اكتمل التثبيت بنجاح! تم إنشاء اختصار على سطح المكتب.";
                    lblStatus.ForeColor = Color.FromArgb(5, 150, 105);
                    btnInstall.Text = "تشغيل التطبيق الآن";
                    btnInstall.Enabled = true;
                    isInstalled = true;
                });
            }
            catch (Exception ex)
            {
                this.Invoke((MethodInvoker)delegate
                {
                    lblStatus.Text = "خطأ أثناء التثبيت: " + ex.Message;
                    lblStatus.ForeColor = Color.Red;
                    btnInstall.Enabled = true;
                    btnBrowse.Enabled = true;
                    progressBar.Style = ProgressBarStyle.Blocks;
                    progressBar.Value = 0;
                });
            }
        }

        private void CreateDesktopShortcut(string folder)
        {
            try
            {
                Type shellType = Type.GetTypeFromProgID("WScript.Shell");
                dynamic shell = Activator.CreateInstance(shellType);
                string desktop = Environment.GetFolderPath(Environment.SpecialFolder.Desktop);
                string shortcutPath = Path.Combine(desktop, "Kafil_El_Yateem.lnk");
                string exePath = Path.Combine(folder, "Kafeel_Elyateem.exe");

                dynamic shortcut = shell.CreateShortcut(shortcutPath);
                shortcut.TargetPath = exePath;
                shortcut.WorkingDirectory = folder;
                shortcut.Description = "جمعية كافل اليتيم الخيرية - النظام المكتبي";
                shortcut.IconLocation = exePath + ", 0";
                shortcut.Save();
            }
            catch { /* Ignore shortcut errors */ }
        }

        [STAThread]
        static void Main()
        {
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            Application.Run(new SetupForm());
        }
    }
}
