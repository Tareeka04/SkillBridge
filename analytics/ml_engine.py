import json, sys, math
import numpy as np
from sklearn.preprocessing import StandardScaler
from sklearn.cluster import KMeans
from sklearn.linear_model import LogisticRegression
from sklearn.model_selection import train_test_split
from sklearn.metrics import accuracy_score

def main():
    raw=sys.stdin.read()
    data=json.loads(raw or '{}')
    x=np.array([[float(data.get(k,0)) for k in ['assessment','practice','mastery','challenge']]],dtype=float)
    # Reproducible modelling population for a local/demo installation with few users.
    rng=np.random.default_rng(42)
    peers=np.clip(rng.normal(loc=x[0],scale=[10,10,9,10],size=(80,4)),0,100)
    X=np.vstack([peers,x])
    scaler=StandardScaler(); Xs=scaler.fit_transform(X)
    km=KMeans(n_clusters=4,random_state=42,n_init=10); labels=km.fit_predict(Xs)
    centers=scaler.inverse_transform(km.cluster_centers_)
    order=np.argsort(centers.mean(axis=1))
    names=['Foundation Learner','Developing Learner','Career Ready','Advanced Performer']
    label_to_name={int(cluster):names[i] for i,cluster in enumerate(order)}
    cluster=int(labels[-1]); profile=label_to_name[cluster]
    # readiness target for supervised demonstration: weighted performance >=70
    readiness=(0.4*X[:,0]+0.25*X[:,1]+0.25*X[:,2]+0.10*X[:,3])
    y=(readiness>=70).astype(int)
    if len(np.unique(y))<2:
        y[:40]=0; y[40:]=1
    Xtr,Xte,ytr,yte=train_test_split(X,y,test_size=.25,random_state=42,stratify=y)
    model=LogisticRegression(max_iter=1000); model.fit(Xtr,ytr)
    pred=model.predict(Xte); acc=accuracy_score(yte,pred)*100
    prob=float(model.predict_proba(x)[0,1]*100)
    current=float(readiness[-1])
    rec=[]
    if data.get('assessment',0)<70: rec.append('Strengthen baseline assessment topics before attempting advanced projects.')
    if data.get('practice',0)<70: rec.append('Complete more practical challenges and review missing concepts.')
    if data.get('mastery',0)<70: rec.append('Review mastery topics and retake the mastery check after practice.')
    if data.get('challenge',0)<70: rec.append('Improve mini-project implementation accuracy and validation.')
    if not rec: rec.append('Maintain your current performance and focus on interview and portfolio evidence.')
    print(json.dumps({'cluster_label':profile,'predicted_readiness':round(prob,2),'model_accuracy':round(acc,2),'current_readiness':round(current,2),'recommendations':rec,'engine':'Python + scikit-learn','model_evaluation_note':'Evaluation uses generated synthetic demonstration records; it is not real-world validation.','generated_at':data.get('generated_at')},ensure_ascii=False))

if __name__=='__main__':
    try: main()
    except Exception as e: print(json.dumps({'error':str(e)}))
