# SkillBridge — Career Guidance & Skill Development Platform

SkillBridge is a web-based career-readiness platform that helps students assess their current skills, identify gaps against a selected career path, follow a learning roadmap, complete practical challenges and monitor progress. The application combines a PHP/MySQL web system with a Python analytics component.

> **Project status:** MCA academic project / local prototype. The application is designed to run locally with XAMPP. It is not presented as a production-hosted service.

## Highlights

- Student registration, sign-in, account recovery and account management
- Six career paths: Data Analyst, Data Scientist, AI/ML Engineer, Cloud Engineer, Full Stack Developer and Cybersecurity Analyst
- Career-based baseline assessment and skill-gap analysis
- Career roadmaps and learning resources
- Practical challenges, submission history and mastery checks
- Career-readiness tracking and placement preparation tools
- Analytics dashboard with descriptive statistics and visualizations
- Python/scikit-learn demonstration using K-Means and Logistic Regression

## Technology stack

| Layer | Technologies |
|---|---|
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5 |
| Backend | PHP 8+, MySQL / MySQLi |
| Analytics | Python 3, Pandas, NumPy, Matplotlib, Seaborn, scikit-learn |
| Local environment | XAMPP, phpMyAdmin, Jupyter Notebook (optional) |

## Application workflow

```mermaid
flowchart TD
    A[Create account / Sign in] --> B[Choose career path]
    B --> C[Baseline assessment]
    C --> D[Skill-gap analysis]
    D --> E[Career roadmap and resources]
    E --> F[Practice challenges]
    F --> G[Skill mastery check]
    G --> H[Updated skill gap]
    H --> I[Career readiness]
    I --> J[Career launchpad]
    J --> K[Analytics dashboard]
```

## Project structure

```text
SkillBridge/
├── analytics/                 # Python ML engine and optional Jupyter notebook
│   ├── ml_engine.py
│   ├── requirements.txt
│   ├── SkillBridge_DataScience.ipynb
│   └── results/                # Per-user runtime output; excluded from Git
├── css/                        # Application styles
├── js/                         # Frontend JavaScript
├── database.sql                # Database schema and initial data
├── db.php                      # Environment-aware MySQL connection
├── auth.php                    # Authentication/session helpers
├── analytics.php               # Student analytics dashboard
├── analytics_export.php        # Authenticated current-user data export
└── README.md
```

## Run locally with XAMPP

### Requirements

- Windows with XAMPP (Apache and MySQL)
- PHP 8+ with MySQLi support
- Python 3.10+ for the automatic analytics engine (optional for the core PHP application)

### Installation

1. Download or clone this repository into XAMPP's `htdocs` folder.

   ```bash
   git clone https://github.com/Tareeka04/SkillBridge.git
   ```

2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`.
4. Create a new, empty database named `skillbridge_db`, or use the included SQL import as described below.
5. Import `database.sql` into the empty database.
6. Check `db.php` settings. The defaults match a standard local XAMPP installation (`localhost`, `root`, blank password, `skillbridge_db`). Optional environment variables are documented in `.env.example`.
7. Open `http://localhost/SkillBridge/`.
8. Create an account, choose a career path and follow the guided workflow.

### Important database warning

`database.sql` starts with `DROP DATABASE IF EXISTS skillbridge_db`. **Importing it deletes and recreates the existing `skillbridge_db` database.** Back up any existing SkillBridge data first. Import it only when creating a fresh installation or when you intentionally want to reset the project database. Do not import it over a database containing learner records you need to keep.

### Python analytics setup

The main PHP application can be used without the optional Python analytics packages. To enable the automatic ML demonstration, install the dependencies from the project root:

```bash
python -m pip install -r analytics/requirements.txt
```

Open the Analytics page while running the local XAMPP application. PHP attempts to locate Python and execute `analytics/ml_engine.py`. If your Python executable is not detected automatically, configure the Python path in `analytics.php` for your local machine.

The Jupyter notebook is optional and intended for development/academic demonstration. It requires a signed-in SkillBridge browser session to fetch the current learner's score summary. The notebook prompts for the local application URL and the `PHPSESSID` cookie at runtime. In Chrome/Edge, find the cookie under Developer Tools → Application → Cookies → `http://localhost`. Do not save the cookie in a notebook cell or share it.

## Data science implementation and limitations

- Descriptive statistics summarize current skill scores.
- Skill-gap calculations compare learner scores with career-specific targets.
- K-Means demonstrates grouping across assessment, practice, mastery and challenge scores.
- Logistic Regression demonstrates a readiness classification workflow.
- Explainable rules generate next-step recommendations.

**Important evaluation note:** The current ML engine generates a reproducible synthetic peer population around the signed-in learner's scores because a local academic installation may have too few learners for meaningful model training. The notebook similarly uses synthetic demonstration records. Therefore, the reported model accuracy and readiness probability are demonstration outputs, not validated real-world predictive performance. The mini-project evaluator is rule-based, not a machine-learning model.

## Security and privacy notes

- The analytics export endpoint requires an authenticated session and returns only the current signed-in user's score summary; it does not accept an arbitrary user ID or a hardcoded shared key.
- Per-user analytics cache files are excluded from Git and blocked from direct web access through Apache configuration.
- Configure non-default database credentials for any environment beyond local XAMPP.
- The local password-recovery flow displays a reset link on screen; a production deployment must deliver reset links through a properly configured email service.
- This academic prototype has not undergone a full production security audit. Add deployment-specific protections (HTTPS, CSRF protection, rate limiting, hardened server configuration and monitored email recovery) before any public hosting with real student data.

## Documentation

- [`analytics/README.md`](analytics/README.md) — analytics setup and notebook instructions
- [`DATA_SCIENCE_PROFESSOR_EXPLANATION.md`](DATA_SCIENCE_PROFESSOR_EXPLANATION.md) — explanation of the data science components

## Author

**Tareeka Rane**  
GitHub: [@Tareeka04](https://github.com/Tareeka04)

---

This project was developed as part of MCA coursework to demonstrate full-stack web development, relational database integration, data analysis and machine-learning concepts.
