import requests

# URL COMPLETA e CORRETA
url = "http://api.openweathermap.org/data/2.5/forecast?lat=48.2833&lon=6.95&appid=6e926ef705ba758fe71d04dbb47f7482&units=metric&lang=fr"

reponse = requests.get(url)
donnees = reponse.json()

jours = 0
for prevision in donnees["list"]:
    if "12:00:00" in prevision["dt_txt"]:
        date = prevision["dt_txt"][:10]
        temp = prevision["main"]["temp"]
        
        print(f"{date} : {temp}°C ")
        jours += 1
        
        if jours == 5:
            break