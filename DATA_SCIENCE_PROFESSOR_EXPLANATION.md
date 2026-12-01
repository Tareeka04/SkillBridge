# SkillBridge — Data Science Project Explanation

SkillBridge is a data-driven career readiness platform. The web layer is PHP/Bootstrap/JavaScript, MySQL stores learner activity, and Python/scikit-learn is the analytical engine.

## Where data science is used
1. Data collection: assessment, practice, mastery, challenge and career data are stored.
2. Data preparation: scores are normalized/validated and transformed into modelling features.
3. Descriptive statistics: mean, median and standard deviation summarize skill performance.
4. Skill-gap analysis: current skill evidence is compared with career targets.
5. Visualization: skill profile, evidence radar, assessment trend and analytics cards communicate patterns.
6. K-Means: groups learner performance patterns using assessment, practice, mastery and challenge features.
7. Logistic Regression: predicts readiness probability from the same performance features.
8. Recommendation engine: identifies the largest evidence gap and suggests the next action.

## Automatic ML
Students do not run Jupyter. When Analytics opens, PHP invokes analytics/ml_engine.py automatically. Jupyter remains included for development, experimentation and viva demonstration.

## Mini-project evaluator
The mini-project evaluator is intentionally rule-based and explainable, not ML. Each real-world project has weighted concepts. Full coverage earns full concept marks, partial coverage earns half credit and missing/incorrect concepts earn zero. The total is combined with explanation depth, structure and clarity. 70% or above is Pass; below 70% is Try Again.

## Mastery check
Mastery options are shuffled per attempt and the correct answer letter is remapped, so the correct choice is not always A.

## Viva statement
"SkillBridge converts learner activity into a structured dataset, applies statistical analysis and visualization, discovers learner patterns with K-Means, predicts readiness with Logistic Regression, and turns the results into explainable learning recommendations. The ML engine is automatically triggered by the web application."
