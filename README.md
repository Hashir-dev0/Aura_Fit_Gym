<div align="center">

# ⚡ AuraFit Gym — AI-Powered Fitness, Pose Coaching & Recovery Ecosystem

<p align="center">
  <strong>An Intelligent Next-Generation Web Fitness Platform Featuring Real-Time Computer Vision Form Correction, Smartwatch Biometric Ingestion, Algorithmic Readiness Scoring, Dynamic AI Workout/Nutrition Planning, and PvP Arena Challenges.</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.0+" />
  <img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL" />
  <img src="https://img.shields.io/badge/OpenAI-GPT--4o--mini-412991?style=for-the-badge&logo=openai&logoColor=white" alt="OpenAI" />
  <img src="https://img.shields.io/badge/Google%20MediaPipe-Pose%20AI-00A67E?style=for-the-badge&logo=google&logoColor=white" alt="MediaPipe Pose" />
  <img src="https://img.shields.io/badge/OAuth-2.0%20Wearables-EB5424?style=for-the-badge&logo=auth0&logoColor=white" alt="OAuth 2.0" />
  <img src="https://img.shields.io/badge/Dompdf-PDF%20Export-FF6C37?style=for-the-badge&logo=adobeacrobatreader&logoColor=white" alt="Dompdf" />
  <img src="https://img.shields.io/badge/Design-Cyberpunk%20Dark%20Aesthetic-B91C2C?style=for-the-badge" alt="Theme" />
</p>

<p align="center">
  <a href="#-about-the-project">About</a> •
  <a href="#-key-system-features">Key Features</a> •
  <a href="#-biometric--ai-architecture">AI & Algorithms</a> •
  <a href="#-tech-stack">Tech Stack</a> •
  <a href="#-getting-started">Getting Started</a> •
  <a href="#-project-structure">Structure</a> •
  <a href="#-security--engineering-standards">Security</a> •
  <a href="#-author">Author</a>
</p>

---

</div>

## 📌 About The Project

**AuraFit Gym** is an elite, intelligent web-based fitness ecosystem that unifies real-time computer vision workout tracking, biometric wearable telemetry, automated exercise science algorithms, and gamified community competitions into a unified, high-performance platform.

Engineered with modern **PHP (strict typing, PDO, modular services)**, **vanilla JavaScript**, **Google MediaPipe**, and **MySQL**, AuraFit delivers an unmatched athletic companion:
- **Client-Side Computer Vision**: Live webcam pose estimation with joint kinematics and audible voice coaching.
- **Smartwatch Biometrics**: Multi-provider OAuth 2.0 integration (Fitbit, Garmin, Apple Health, Samsung Health, Google Fit) with AES-256 encrypted credential vaults.
- **Scientific Recovery Scoring**: Algorithmic daily readiness scoring calculating CNS fatigue, sleep staging, RHR, HRV, and overtraining risk.
- **Hybrid AI Generation**: OpenAI GPT-4o-mini structured JSON planning paired with deterministic rule-based calorie, macro, and workout split calculators.
- **PvP Arena & Gamification**: Time-capped community challenges, live rep counting stopwatches, friend invites, and streak leaderboards.
- **Exportable PDF Dossiers**: Vector-accurate, branded personal training & meal plan documents generated via **Dompdf**.

---

## ✨ Key System Features

### 🏋️ 1. AI Real-Time Form Correction & Pose Tracking
- **Google MediaPipe Pose Engine**: Client-side computer vision analyzing 33 full-body skeletal 3D landmarks in real time directly within the browser (zero server video lag).
- **Biomechanical Kinematics**: Calculates precise joint angles in real time (hip-knee-ankle angles for squats, elbow-shoulder angles for pushups/lunges/planks/jumping jacks).
- **Automated Rep & Score Analytics**: Live state tracking (`Up` vs `Down`), automatic rep counting, and instantaneous 0–100% form accuracy scoring with color-coded meters.
- **IronBuddy AI Voice Coach**: Hands-free audible feedback powered by browser **SpeechRecognition & SpeechSynthesis** to guide posture adjustments mid-set without needing to glance at the screen.

### ⌚ 2. Smartwatch & Wearable Biometric Hub
- **Multi-Provider OAuth 2.0 Integration**: Live authorization code flow with automatic background token refreshes for **Fitbit, Garmin Connect, Google Fit, Apple Health, and Samsung Health**.
- **AES-256-CBC Security Vault**: Enterprise-grade credential encryption storing all third-party access and refresh tokens with unique initialization vectors (`random_bytes(16)`).
- **Normalized Telemetry Pipeline**: Standardizes resting heart rate (RHR), Heart Rate Variability (HRV), daily steps, active caloric expenditure, and multi-phase sleep duration.
- **Early Overtraining Warning System**: Detects rising 3-day baseline RHR trends (+5 to +10 bpm) and declining HRV spikes (-10 to -20 ms) to prevent central nervous system burnout.

### 🔋 3. Algorithmic Recovery & Readiness Engine
- **Weighted Daily Recovery Composite**: Evaluates sleep duration (30%), sleep quality (20%), subjective energy (20%), muscle soreness (15%), stress levels (10%), and previous session load (5%).
- **Dynamic Readiness Zones**:
  - 🟢 **Ready for Heavy Training (80–100)**: Prime neurological recovery, optimal for personal records (PRs) and heavy compound lifts.
  - 🟡 **Moderate Training (60–79)**: Controlled training volume, maintenance sets, and hypertrophy work.
  - 🔴 **Recovery Recommended (0–59)**: High systemic fatigue detected, active mobility, light walking, or rest advised.
- **Predictive AI Insights**: 14-day rolling trend analysis delivering automated coaching advice and muscle group recovery guidance.

### 🧠 4. Dynamic AI Plan Generator & PDF Dossier
- **Hybrid AI Architecture**: Couples OpenAI GPT-4o-mini structured JSON generation with an offline mathematical deterministic engine tailored to user BMI, gender, fitness goals, and training environment (Home vs Gym).
- **Comprehensive 7-Day Routine Splits**: Auto-balances Push/Pull/Legs, Upper/Lower, HIIT conditioning, and Active Recovery routines with sets, rep targets, rest periods, and tempo cues.
- **Caloric & Macronutrient Engine**: Computes exact BMR/TDEE values, caloric surpluses/deficits, protein/carb/fat splits, scheduled daily meals, and hydration minimums.
- **Dompdf Vector Export**: Instant one-click PDF generation producing clean, branded workout and diet dossiers for offline logging.

### ⚔️ 5. AuraFit Arena & Community Gamification
- **Time-Capped Community WODs**: Interactive challenges (e.g., *100 Push-ups in 30 min*, *150 Squats in 25 min*) with live stopwatch clocks and rep logs.
- **Aura Points & Leaderboards**: Gamification engine rewarding workout completion, consistency streaks, and challenge milestones.
- **Social Invites & Head-to-Head Challenges**: Unique invite token generator (`AURA-XXXXXXXX`) to recruit workout partners, accept friend invites, and send direct challenge matches.

### 📅 6. Interactive Class Timetable & Schedule Management
- **Filterable Category Matrix**: Schedule explorer supporting Flexibility, Cardio, HIIT, Bodybuilding, and CrossFit classes across all days of the week.

---

## 🧮 Biometric & AI Architecture

```mermaid
flowchart TD
    A[Member Onboarding / Profile] --> B[PlanGenerator Engine]
    B -->|OpenAI API / Heuristics| C[7-Day Custom Workout & Macro Plan]
    C --> D[PDF Plan Export - Dompdf]

    E[Live Webcam Stream] --> F[MediaPipe Pose AI Engine]
    F --> G[Joint Angle Math & Kinematics]
    G --> H[Live Rep Counter & Form Score]
    H --> I[IronBuddy AI Voice Coach]

    J[Smartwatch / Wearables OAuth] --> K[AES-256 Encrypted Sync]
    K --> L[Biometric Ingestion: RHR, HRV, Sleep]
    L --> M[Recovery & Readiness Algorithm]
    M --> N[Daily Readiness Score & Overtraining Warning]

    H & N --> O[AuraFit Arena & Global Leaderboard]
```

### Readiness Score Mathematical Formula:
$$\text{Readiness} = 0.60 \times \text{Recovery}_{\text{today}} + 0.20 \times \overline{\text{Recovery}}_{7\text{d}} + 0.10 \times \text{Consistency} + 0.10 \times \text{Fatigue}^{-1}$$

---

## 🛠️ Tech Stack & Dependencies

| Category | Technology | Description |
| :--- | :--- | :--- |
| **Backend Core** | **PHP 8.0+ (Strict Types)** | High-performance modular backend architecture & REST APIs |
| **Database** | **MySQL 8.0 / MariaDB** | Relational schema with indexed tables and JSON attributes |
| **AI Computer Vision** | **Google MediaPipe Pose** | Client-side 33-landmark skeleton tracking and joint angle math |
| **AI LLM Engine** | **OpenAI GPT-4o-mini** | Structured JSON generation for adaptive workouts & meal plans |
| **Wearable OAuth** | **OAuth 2.0 + AES-256-CBC** | Fitbit, Garmin, Google Fit, Apple Health, Samsung Health |
| **PDF Generation** | **Dompdf (v3.0)** | Automated vector PDF document generation |
| **Speech AI** | **Web Speech API** | Hands-free speech recognition & audio voice synthesis |
| **Frontend UI** | **Vanilla HTML5, CSS3, ES6+ JS** | Bespoke Cyberpunk/Dark athletic UI with zero heavy CSS bloat |

---

## 🚀 Getting Started

Follow these steps to set up and run **AuraFit Gym** locally on your machine.

### Prerequisites
- [PHP 8.0 or higher](https://www.php.net/downloads)
- [MySQL 8.0+](https://dev.mysql.com/downloads/) (or via XAMPP, WAMP, Laragon)
- [Composer](https://getcomposer.org/)
- [Git](https://git-scm.com/)

---

### 1. Clone the Repository
```bash
git clone https://github.com/Hashir-dev0/Aura_Fit_Gym.git
cd Aura_Fit_Gym
```

### 2. Install Composer Dependencies
```bash
composer install
```

### 3. Configure Database Connection
Inspect `config/database.php` and verify your MySQL credentials:
```php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbName = 'aurafit_gym';
```

*(Optional)* To enable live OpenAI plan generation, configure your API key in `config/ai.php`:
```php
return [
    'openai_api_key' => 'YOUR_OPENAI_API_KEY',
    'openai_model'   => 'gpt-4o-mini',
];
```

### 4. Initialize Database via One-Click Setup
Start your local PHP development server or place the repository in your web root (`htdocs` / `www`):

```bash
php -S localhost:8000
```

Open your browser and navigate to:
```text
http://localhost:8000/setup.php
```

> **Note**: `setup.php` automatically creates the `aurafit_gym` database, runs all schema tables and migrations, and seeds sample demo athletes for instant testing (`@aurafit.demo` — Password: `AuraFit123!`).

### 5. Launch the Application
Navigate to:
```text
http://localhost:8000/index.php
```

---

## 📂 Project Structure

```plaintext
Aura_Fit_Gym/
├── api/                         # RESTful API Endpoints
│   ├── arena.php                # Arena challenges, rep updates & timers
│   ├── leaderboard.php          # Real-time points & streak rankings
│   ├── onboarding.php           # Profile questionnaire submission
│   ├── progress.php             # Daily workout & meal tracker API
│   ├── recovery.php             # Daily recovery scoring & check-in
│   ├── schedule.php             # Filterable class schedule endpoints
│   └── wearables.php            # Smartwatch OAuth sync & live biometrics
├── assets/                      # Static Application Assets
│   ├── css/                     # Modern modular styles (Dark Cyberpunk Theme)
│   ├── js/                      # Frontend controllers & MediaPipe Pose logic
│   └── images/                  # Exercises posture previews, badges, icons
├── auth/                        # Authentication controllers & handlers
├── config/                      # Application Configuration
│   ├── database.php             # PDO database connection setup
│   ├── ai.php                   # OpenAI API configuration
│   └── wearables.php            # Smartwatch OAuth client IDs & scopes
├── database/                    # Database Migrations & Schemas
│   ├── schema.sql               # Core users, profiles, progress & schedule
│   ├── migrate_arena.sql        # Community challenges & attempt logging
│   ├── migrate_friends_v2.sql   # Bidirectional friendships & invite tokens
│   ├── migrate_recovery.sql     # Daily readiness & recovery logs
│   └── migrate_wearables_v2.sql # Encrypted wearable connection tokens
├── includes/                    # Core Business Logic & View Partials
│   ├── PlanGenerator.php        # Hybrid AI / algorithmic workout & nutrition builder
│   ├── arena.php                # Arena management, matchmaking & invites
│   ├── smartwatch.php           # OAuth 2.0 handler & multi-device biometric sync
│   ├── recovery.php             # Readiness calculation & overtraining detector
│   ├── fitness.php              # BMR, TDEE, BMI & calorie math helpers
│   ├── plan-document.php        # Dompdf HTML template builder
│   ├── header.php / footer.php  # Semantic navigation & layout wrappers
│   └── seed-dummy-users.php     # Demo athletes seed generator
├── dashboard.php                # Central Member Command Center
├── form-correction.php          # Real-time MediaPipe AI Vision & Voice Coach
├── onboarding.php               # Multi-step fitness calibration questionnaire
├── export-plan.php              # Dynamic PDF plan generator
├── index.php                    # Public landing page with showcase & schedule
├── setup.php                    # Automated DB installer & migration runner
├── composer.json                # PHP dependency management
└── README.md                    # Project documentation
```

---

## 🛡️ Security & Engineering Standards

- 🔒 **Cryptographic Token Protection**: Wearable OAuth tokens encrypted via `AES-256-CBC` with cryptographically random initialization vectors (`random_bytes(16)`).
- 🛡️ **SQL Injection Prevention**: 100% parameter-bound queries via PHP Data Objects (`PDO`).
- 🧹 **XSS & Output Sanitization**: Strict HTML entity sanitization (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) across all rendered outputs.
- ⚙️ **Strict Typing**: Enforced `declare(strict_types=1);` across all backend modules for strict type safety.
- ⚡ **Zero-Bloat Performance**: Fully custom, lightweight CSS & JS with zero heavy front-end UI libraries for lightning-fast page speed.

---

## 👨‍💻 Author

**Hashir Arain**
- **GitHub**: [@Hashir-dev0](https://github.com/Hashir-dev0)
- **Email**: [hashir.dev01@gmail.com](mailto:hashir.dev01@gmail.com)

---

<div align="center">
  <sub>Built with ❤️ by Hashir Arain • AuraFit Gym Ecosystem</sub>
</div>
