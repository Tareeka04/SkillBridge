# SkillBridge Data Science & Machine Learning Component

This folder contains the Python analytics engine and an optional Jupyter notebook used to demonstrate data preparation, descriptive statistics, visualization, K-Means clustering, Logistic Regression and explainable recommendations.

## Automatic application integration

The PHP Analytics page invokes `ml_engine.py` with the currently signed-in learner's assessment, practice, mastery and challenge scores. Generated output is stored in `results/analytics_results_<user_id>.json`. The application reads only the current user's cache. Generated JSON/CSV output is intentionally excluded from Git and blocked from direct web access.

## Install dependencies

From the project root run:

```bash
python -m pip install -r analytics/requirements.txt
```

Python is optional for the core PHP application. The analytics dashboard still displays its PHP/MySQL metrics if Python or the ML packages are unavailable.

## Optional Jupyter notebook

1. Start Apache and MySQL in XAMPP.
2. Open SkillBridge in your browser and sign in.
3. Open `SkillBridge_DataScience.ipynb` in Jupyter from this folder.
4. Run the configuration cell, enter the local application URL when prompted, then enter the `PHPSESSID` value from your signed-in browser session when prompted. In Chrome/Edge, open Developer Tools → Application → Cookies → `http://localhost` and copy only the `PHPSESSID` value. The cookie is requested at runtime and is not stored in the notebook. Never paste it into a notebook cell or commit it.
5. Run the cells in order. The authenticated export returns only the signed-in learner's score summary.
6. Refresh the Analytics page for that same user.

Do not share the session cookie or commit generated result files.

## Model limitations

The engine creates a reproducible synthetic peer population around the learner's score profile to demonstrate clustering and classification when there are too few real learners. The resulting model accuracy and readiness probability are illustrative only and are not validated real-world performance.
