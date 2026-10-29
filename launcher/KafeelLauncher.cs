using System;
using System.Diagnostics;
using System.Drawing;
using System.IO;
using System.Runtime.InteropServices;
using System.Threading;
using System.Windows.Forms;

namespace KafeelElyateem
{
    public class SplashScreen : Form
    {
        private ProgressBar progressBar;
        private Label lblTitle;
        private Label lblSubtitle;
        private Label lblStatus;
        private System.Windows.Forms.Timer pollTimer;
        private Thread workerThread;
        private bool appStarted = false;
        private int pollCount = 0;

        [DllImport("user32.dll")]
        private static extern bool SetForegroundWindow(IntPtr hWnd);

        [DllImport("user32.dll")]
        private static extern bool ShowWindowAsync(IntPtr hWnd, int nCmdShow);

        public SplashScreen()
        {
            this.Text = "جمعية كافل اليتيم الخيرية - جاري التشغيل";
            this.Width = 520;
            this.Height = 290;
            this.FormBorderStyle = FormBorderStyle.None;
            this.StartPosition = FormStartPosition.CenterScreen;
            this.BackColor = Color.White;
            this.TopMost = true;

            // Header Panel
            Panel topPanel = new Panel();
            topPanel.Dock = DockStyle.Top;
            topPanel.Height = 85;
            topPanel.BackColor = Color.FromArgb(5, 150, 105); // Emerald-600
            this.Controls.Add(topPanel);

            lblTitle = new Label();
            lblTitle.Text = "جمعية كافل اليتيم الخيرية";
            lblTitle.Font = new Font("Segoe UI", 18, FontStyle.Bold);
            lblTitle.ForeColor = Color.White;
            lblTitle.Dock = DockStyle.Top;
            lblTitle.Height = 48;
            lblTitle.TextAlign = ContentAlignment.MiddleCenter;
            topPanel.Controls.Add(lblTitle);

            lblSubtitle = new Label();
            lblSubtitle.Text = "نظام إدارة الأيتام والمساعدات والمالية — الإصدار المكتبي";
            lblSubtitle.Font = new Font("Segoe UI", 10, FontStyle.Regular);
            lblSubtitle.ForeColor = Color.FromArgb(209, 250, 229); // Emerald-100
            lblSubtitle.Dock = DockStyle.Bottom;
            lblSubtitle.Height = 32;
            lblSubtitle.TextAlign = ContentAlignment.TopCenter;
            topPanel.Controls.Add(lblSubtitle);

            // Center Panel with Progress
            Panel centerPanel = new Panel();
            centerPanel.Dock = DockStyle.Fill;
            centerPanel.Padding = new Padding(30, 25, 30, 20);
            this.Controls.Add(centerPanel);

            lblStatus = new Label();
            lblStatus.Text = "جاري تهيئة النظام وقاعدة البيانات... يرجى الانتظار";
            lblStatus.Font = new Font("Segoe UI", 10, FontStyle.Regular);
            lblStatus.ForeColor = Color.FromArgb(55, 65, 81); // Slate-700
            lblStatus.Dock = DockStyle.Top;
            lblStatus.Height = 35;
            lblStatus.TextAlign = ContentAlignment.MiddleCenter;
            centerPanel.Controls.Add(lblStatus);

            progressBar = new ProgressBar();
            progressBar.Style = ProgressBarStyle.Marquee;
            progressBar.MarqueeAnimationSpeed = 25;
            progressBar.Dock = DockStyle.Top;
            progressBar.Height = 18;
            centerPanel.Controls.Add(progressBar);

            Label lblNote = new Label();
            lblNote.Text = "العمل دون اتصال بالإنترنت (100% Offline) • الإصدار 1.0";
            lblNote.Font = new Font("Segoe UI", 8, FontStyle.Italic);
            lblNote.ForeColor = Color.FromArgb(156, 163, 175); // Slate-400
            lblNote.Dock = DockStyle.Bottom;
            lblNote.Height = 25;
            lblNote.TextAlign = ContentAlignment.MiddleCenter;
            centerPanel.Controls.Add(lblNote);

            // Paint elegant 2px emerald border
            this.Paint += (s, e) =>
            {
                using (Pen pen = new Pen(Color.FromArgb(5, 150, 105), 2))
                {
                    e.Graphics.DrawRectangle(pen, 0, 0, this.Width - 1, this.Height - 1);
                }
            };

            // Start worker thread
            workerThread = new Thread(RunAppBackground);
            workerThread.IsBackground = true;
            workerThread.Start();

            // Polling timer to monitor readiness and close splash
            pollTimer = new System.Windows.Forms.Timer();
            pollTimer.Interval = 1000;
            pollTimer.Tick += PollTimer_Tick;
            pollTimer.Start();
        }

        private void PollTimer_Tick(object sender, EventArgs e)
        {
            pollCount++;

            // Update status text progressively
            if (pollCount == 3)
            {
                lblStatus.Text = "جاري الاتصال بقاعدة البيانات المحلية...";
            }
            else if (pollCount == 6)
            {
                lblStatus.Text = "جاري فتح نافذة التطبيق...";
            }

            // Check if Electron window or NativePHP is running
            Process[] procs = Process.GetProcessesByName("electron");
            if (procs.Length > 0 && pollCount >= 4)
            {
                foreach (Process p in procs)
                {
                    if (p.MainWindowHandle != IntPtr.Zero)
                    {
                        ShowWindowAsync(p.MainWindowHandle, 9); // SW_RESTORE
                        SetForegroundWindow(p.MainWindowHandle);
                        break;
                    }
                }

                // Smooth exit
                pollTimer.Stop();
                this.Hide();
                this.Close();
                Application.Exit();
                return;
            }

            // Fallback timeout after 18 seconds
            if (pollCount >= 18)
            {
                pollTimer.Stop();
                this.Hide();
                this.Close();
                Application.Exit();
            }
        }

        private void RunAppBackground()
        {
            try
            {
                string baseDir = AppDomain.CurrentDomain.BaseDirectory;

                // 1. Check if Electron is already running
                Process[] existing = Process.GetProcessesByName("electron");
                if (existing.Length > 0)
                {
                    return; // Already running, PollTimer will focus it
                }

                // 2. Resolve PHP Binary (check bundled runtime first, then winget, then system)
                string phpBin = Path.Combine(baseDir, "runtime", "php", "php.exe");
                if (!File.Exists(phpBin))
                {
                    phpBin = @"C:\Users\AhmedBahmani\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe";
                }
                if (!File.Exists(phpBin))
                {
                    phpBin = "php";
                }

                // 3. Setup environment PATH
                string nodeDir = @"C:\Program Files\nodejs";
                string npmRoaming = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.ApplicationData), "npm");
                string bundledPhpDir = Path.Combine(baseDir, "runtime", "php");
                string wingetPhpDir = @"C:\Users\AhmedBahmani\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe";

                string currentPath = Environment.GetEnvironmentVariable("PATH", EnvironmentVariableTarget.Process) ?? "";
                string newPath = string.Format("{0};{1};{2};{3};{4}", bundledPhpDir, wingetPhpDir, nodeDir, npmRoaming, currentPath);

                // 4. Start NativePHP dev server silently in background (NO console window!)
                ProcessStartInfo psi = new ProcessStartInfo();
                psi.FileName = phpBin;
                psi.Arguments = "artisan native:run";
                psi.WorkingDirectory = baseDir;
                psi.CreateNoWindow = true;
                psi.UseShellExecute = false;
                psi.WindowStyle = ProcessWindowStyle.Hidden;
                psi.EnvironmentVariables["PATH"] = newPath;

                Process.Start(psi);
            }
            catch (Exception ex)
            {
                // In case of error, show friendly message
                this.Invoke((MethodInvoker)delegate
                {
                    lblStatus.Text = "تنبيه: جاري تشغيل الواجهة البديلة...";
                });
            }
        }

        [STAThread]
        static void Main()
        {
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            Application.Run(new SplashScreen());
        }
    }
}
