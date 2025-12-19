# 🚀 Test TEC-RDC

Este projeto é um ambiente Laravel containerizado usando **Docker** e **Docker Compose**.  
Você não precisa instalar PHP, Composer ou MySQL localmente — tudo roda em containers.

---

## 📋 Pré-requisitos

- [Docker](https://www.docker.com/get-started) >= 20.x
- [Docker Compose](https://docs.docker.com/compose/install/)

---

## ⚙️ Como rodar o projeto

### 1.Subir os Containers

docker compose up -d --build

### 2.Instalar dependências do Laravel

docker exec -it {container.id} composer install

### 3.Rodar as Migrations

docker exec -it {container.id} php artisan migrate

## Observações

Não é necessário trocar nada no .ENV os dados necessários para que o sistema funcione já se encontram configurados via Nginx e Docker

Para pegar o id do container use o comando docker ps

Frontend se encontra em Localhost:8080

Api Está em Localhost 80

Caso haja duvidas no uso da Api Observar a documentação do Swagger em localhost/api/documentation
