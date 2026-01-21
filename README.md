# Zadanie 2

Zadanie polegało na zaimplementowaniu jednego ze stack'ów programistycznych ze strony [https://www.w3schools.com/whatis/whatis_fullstack.asp](https://www.w3schools.com/whatis/whatis_fullstack.asp). W tym przypadku wybrany został stack LEMP (Linux + Nginx + Mysql + Php).

Zaimplementowana aplikacja to prosta tablica wiadomości użytkowników, z możliwością tworzenia konta oraz logowania się na nie.

![strona główna serwisu](img/strona_g.png)

Aplikacja podzielona jest na 3 główne komponenty:
- Proxy na bazie Nginx
- Serwer Php aplikacji
- Baza danych MySQL


Korzystając z polityk sieciowych dostępnych do określenia dla wyżej wymienionych komponentów aplikacji, dostęp sieciowy do poszxczególnych komponentów jest kontrolowany przez polityki sieciowe.

Dostęp do aplikacji z zewnątrz przez domenę `http://brilliantapp.zed` realizowany jest przez *Ingress*, który przekierowuje ruch zewnętrzny z portu 80 kierujący się na wcześniej wymienioną domenę do proxy nginx.

## Aplikacja

Aplikacja zkłada się z 3 widoków:
- główngo
- logowania
- rejestracji

### Widok główny

![strona główna serwisu](img/strona_g.png)

Pozwala zobaczyć wstawione wiadomości oraz po zalogowaniu dodać własne.

### Widok logowania

![widok logowania](img/login_v.png)

Pozwala użytkownikom zalogować się na wcześniej utworzone konto.

### Widok rejestracji

![widok rejestracji](img/register_v.png)

Pozwala użytkownikom stworzyć konto w serwisie

---

Ze względu na wymaganie posiadania statycznych assetów przez proxy, pliki projektowe zostału umieszczone zarówno w obrazach dla proxy jak i w obrazie serwera php.

## Obrazy Docker

Komponenty proxy i serwer, oparte są na podstawie stworzonych obrazów docker.

Definicje obrazów znajdują się koleno w:

- dla obrazu Nginx - [php Dockerfile](nginx-proxy/Dockerfile)
- dla obrazu php - [nginx Dockerfile](phpend/Dockerfile)

Aby definicje mogł skorzystać ze zbudowanych obrazów albo należy je umieścić w repozytorium z którego minikube będzie w stanie je pobrać, lub wykonać komendę `eval $(minikube docker-env)` a następnie zbudować obrazy do wersji podanej w definicjach obiektów k8s. 

### Obraz Nginx

Opary jest na bazie obrazu `nginx:latest`. Nadpisuje domyślną konfigurację nginx stworzoną do projektu, a następnie udostępnia port 80 (http).

### Obraz Php

Oparty na obrazie `php:8.2-fpm-alpine`. Kopiuje pliki projektowe do odpowiedniej lokalizacji w systemie plików, a następnie installuje rozszerzenie `mysqli` do obsługi bazy danych. Udostępniony port to 9000.

## Definicje k8s

Pliki definiujące wszystkie obiekty wdrażane do klastra minikube, znajdują się w [k8s-definitions](k8s-definitions/).

Podzielone są one na 4 segmenty:
- [db](k8s-definitions/db/) - baza danych
- [proxy](k8s-definitions/proxy/) - proxy
- [server](k8s-definitions/server/) - serwer php
- [ingress](k8s-definitions/ingress.yaml) - ingress

Poniżej krótko omównione zostaną wszystkie pliki definicji:

### [map-db.yaml](k8s-definitions/db/map-db.yaml)

Definicja pliku init.sql który inicjuje bazę danych przy pierwszym jej uruchomieniu.

### [policy-db.yaml](k8s-definitions/db/policy-db.yaml)

Polityka sieciowa bazy danych. Przyjmuje tylko ruch z podów z etykietą serwera php przez port 3306 oraz wypuszcza ruch tylko do podów serwera php.

### [secret-db.yaml](k8s-definitions/db/secret-db.yaml)

Zawarte są w nim sekrety, takie jak hasło roota bazy danych i nazwa bazy danych.

### [service-db.yaml](k8s-definitions/db/service-db.yaml)

Definicja serwisu bazy danych który dla poda mysql, tworzy możliwość ruchu sieciowego przez port 3306.

### [set-db.yaml](k8s-definitions/db/set-db.yaml)

Stateful Set, czyli definicja poda bazy danych oraz VolumeClaim do którego ma zostać pod podpięty. W definicji poda pobierane są zmienne środowiskowe oraz mysql-init, odpowiedzialne za definicję wcześniej wspomnianych sekretów oraz pliku inicjalizacyjnego. VolumeClaim danych w bazie ma 2Gi przestrzeni.

### [deploy-nginx.yaml](k8s-definitions/proxy/deploy-nginx.yaml)

Definicja deploymentu proxy. Posiada 2 zdefiniowane repliki ale ze względu na to że tylko serwer posiada skaler, nie podane są limity zasobów podów. Deployment oparty na wcześniej zbudowanym obrazie `nginx-proxy`.

### [policy-nginx.yaml](k8s-definitions/proxy/policy-nginx.yaml)

Definicja polityki sieciowej dla proxy. Reguła ingress wpuszcza cały ruch sieciowy ale tylko przez port 80. Reguły wyjściowe są odpowiedzialne za kontakt z serwerem ale również na kontakt z DNS kubernetesa, co jest wymagane przy użyciu Ingress.

### [service-nginx.yaml](k8s-definitions/proxy/service-nginx.yaml)

W serwisie dla proxy zdefiniowane są port główny (80) do którego mają mieć dostęp użytkownicy oraz nodePort który jest potrzebny do tunelowania.

### [deploy-php.yaml](k8s-definitions/server/deploy-php.yaml)

Definicja deploymentu opartego na stworzonym obrazie `php-fpm`. Zakłada domyślną ilość replik jako 3 ale określenie limitów w sekcji `containers` pozwala autoskalerowi zwiększyć ten limit w przypadku dużej ilośći zapytań. Dodatkowo pobiera informacje na temat sekretów mysql, co jest używane podczas połączenia z bazą danych. Eksponowany port podów do 9000.

### [policy-php.yaml](k8s-definitions/server/policy-php.yaml)

Definicja polityki sieciowej serwera php. Dopusza przyjmowanie ruchu tylko z podów `nginx-proxy` przez port 9000. Ruch wychodzący jest ograniczony do komunikacji z podem `mysql` przez port 3306 i komunikacji z przestrzenią nazw `kube-system`, co było wymagane do działania domeny Ingress.

### [scaler-php.yaml](k8s-definitions/server/scaler-php.yaml)

Skaler serwera zakłada minimalną ilość podów jako 3 a maksymalną jako 10. Przy sytuacji gdy jakiś z podów osiągnie 50% utylizacji limitu wykorzystania CPU tworzony jest nowy pod.

### [service-php.yaml](k8s-definitions/server/service-php.yaml)

Serwis dla podów php otwiera porty 9000 serwera do ruchu pomiędzy nim a proxy. Dodatkowo korzystając z `sessionAffinity` ustawionego jako `ClientIP`, sprawia to że w obrębie sesji użytkownik będzie miał dostęp do tego samego poda, co zapobiega niektórym błędom związanym z nieprawidłowym stanem sesji.

### [ingress.yaml](k8s-definitions/ingress.yaml)

Definicja ingressu dla proxy określa domenę aplikacji - `brilliantapp.zed` - oraz przez jaki port ma być ona dostępna (80). Path zostało określone jako `/` a pathtype jako `Prefix` co oznacza że endpointy będące dziećmi `/` będą traktowane tak samo, co umożliwi poprawne działanie serwisu odwołując się do tej domeny. Ingress połączony jest z serwisem nginx - `nginx-proxy-service`.

## Test działania

Po wdrożeniu wszystkich elementów znajdująch się w lokalizacji `k8s-definitions` aplikacja powinna być dostępna z poziomu maszyny macierzystej jeżeli minikube znajduje się na niej bezpośrednio. Poniżej zrzut ekranu widoku konsoli, któe jest de facto 'bezpośrednio' połączona z aplikacją:

![curl do strony glownej](img/index_curl.png)

Poniżej efekt odwołania się do podstrony `login.php`, co udowadnia że wszystkie ścieżki aplikacji są interpretowane zgodnie z definicją w Ingress.

![curl do login.php](img/login_curl.png)

Dostęp do przeglądarkowej wersji aplikacji był utrudniony na maszynie macierzystej ze względu na setup: Windows -> WSL.

Dla wersji aplikacji jeszcze bez ingressu komenda:

```minikube service nginx-proxy-service --url```

pozwala na połączenie się z aplikacją przez eksponowany port minikube'a.

Dla wersji z Ingress należało wykonać następujące kroki:

1. otwozyć okno konsoli (WSL) i wykonać w nim komendę `minikube tunnel`, która pozwoli maszynie macierzystej uzyskać dostęp do aplikacji przez ingress.
2. dodać wpis do `C:\Windows\System32\drivers\etc\hosts` o treści `{minikube_ip} brilliantapp.zed` gdzie *minicube_ip* to adres ip minikube otrzymany po wpisaniu `minikube ip` w oknie konsoli.

Efekty powyższych działań widoczne są poniżej:

Strona główna połączenia przez domenę:
![strona glowna](img/browser_domain.png)

Podstrona przez domenę:
![rejestracja](img/register_domain.png)

## Test funckjonalności aplikacji

Stwórzmy nowego użytkownika z loginem/hasłem `buty`.

![rejestracja butow](img/rej_test.png)

Po wysłaniu form'a przenoszeni jesteśmy na stronę `login.php`. Zalogujmy się na utworzonego użytkownika.

![logowanie butow](img/log_test.png)

Po zalogowaniu trafiamy na stronę główną serwisu oraz pojawia się możliwość napisania wiadomości. Napiszmy wiadomość.

![wiadomosc buta](img/msg_test.png)

Po wysłaniu wiadomości do serwisu, strona odświeża się a my widzimy nową wiadomość od utworzonego użytkownika.

![wiadomosc buta2](img/msg_test2.png)