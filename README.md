# 🎉 Convite & RSVP de Aniversário

Sistema web completo para gerenciar o convite de uma festa de aniversário (ou qualquer
evento): os convidados confirmam presença pelo telefone, escolhem presentes de uma
lista e pagam via PIX (com QR Code gerado na hora), enquanto o anfitrião acompanha
tudo por um painel administrativo.

Feito em PHP puro (sem framework) + MySQL — roda em qualquer hospedagem compartilhada
ou no XAMPP local, sem dependências externas.

> Este projeto nasceu para uma festa de 40 anos e foi aberto como código livre para
> quem quiser organizar o convite do próprio evento. 🎂

## ✨ Funcionalidades

- **Identificação por telefone** — sem necessidade de senha para o convidado, apenas o número cadastrado pelo anfitrião.
- **Confirmação de presença (RSVP)** — convidado confirma ou recusa, com limite de acompanhantes por convite e prazo de resposta configurável.
- **Lista de presentes com PIX** — cada presente gera um QR Code PIX (Copia e Cola) com o valor sugerido, além de uma opção de "contribuição livre".
- **Painel administrativo** — dashboard com estatísticas (confirmados, recusados, pendentes, acompanhantes), CRUD de convidados e de presentes (com upload de imagem).
- **Sem dependências externas** — PHP puro com PDO, Bootstrap via CDN, sem Composer nem build step.

## 🧱 Stack

- PHP 8+ (PDO / MySQL)
- MySQL / MariaDB
- Bootstrap 5 + Bootstrap Icons (admin)
- CSS e JS próprios (público)

## 🚀 Como rodar localmente

1. **Clone o repositório** dentro da pasta do seu servidor (ex.: `htdocs` do XAMPP):
   ```bash
   git clone https://github.com/hagarprieto/convite-aniversario-rsvp.git
   ```

2. **Crie o arquivo de configuração** a partir do modelo:
   ```bash
   cp config.sample.php config.php
   ```
   Edite `config.php` com os dados do seu banco de dados, do seu evento e da sua
   chave PIX. Esse arquivo fica de fora do Git (veja `.gitignore`) — suas
   credenciais nunca serão publicadas.

3. **Crie o banco de dados**, de uma das duas formas:
   - **Automática (recomendada):** acesse `http://localhost/convite-aniversario-rsvp/setup/install.php`
     pelo navegador (ajuste o nome da pasta se tiver clonado com outro nome). Ele
     cria o banco, as tabelas e um admin padrão (`admin` / `admin123`).
   - **Manual:** importe a estrutura pública em [`database/schema.sql`](database/schema.sql)
     no seu banco e crie o admin manualmente (veja abaixo).

4. **Apague ou proteja `setup/install.php`** depois de instalar — ele recria o banco
   se for acessado de novo.

5. **Troque a senha do admin padrão** assim que acessar o painel pela primeira vez.

6. Coloque uma imagem de banner em `assets/img/topo.png` (usada no topo de todas as
   páginas públicas) — essa pasta é ignorada pelo Git de propósito, então cada
   evento usa a sua própria arte.

### Criando um admin manualmente

```sql
INSERT INTO admins (username, password_hash)
VALUES ('admin', '$2y$10$...'); -- gere o hash com password_hash() em PHP
```

```php
<?php echo password_hash('sua_senha', PASSWORD_DEFAULT);
```

## 🎨 Personalização

Praticamente todo o texto visível para os convidados é configurável em `config.php` —
não é necessário editar HTML para adaptar o sistema ao seu evento:

| Constante              | O que controla                                            |
|-------------------------|-----------------------------------------------------------|
| `SITE_NAME`             | Título das páginas e nome exibido no admin                |
| `OWNER_NAME`            | Nome em destaque na home                                  |
| `OWNER_AGE_LABEL`       | Subtítulo abaixo do nome (ex.: "40 anos", "Vamos casar!") |
| `EVENT_DATE_FORMATTED`  | Data do evento (texto livre)                              |
| `EVENT_TIME`            | Horário do evento                                          |
| `EVENT_VENUE`           | Nome do local                                               |
| `EVENT_ADDRESS`         | Endereço exibido no card do local                          |
| `EVENT_MAP_URL`         | Link do Google Maps                                        |
| `FOOTER_MESSAGE`        | Mensagem do rodapé das páginas públicas                    |
| `ADMIN_BRAND`           | Nome exibido no painel administrativo                      |
| `PIX_KEY` / `PIX_MERCHANT_NAME` / `PIX_MERCHANT_CITY` | Dados usados para gerar os QR Codes PIX |

Cores e estilo visual ficam em [`assets/css/style.css`](assets/css/style.css)
(público) e [`admin/assets/admin.css`](admin/assets/admin.css) (admin) — procure
pelas variáveis CSS (`--gold`, `--bg`, etc.) no topo do arquivo.

## 🗄️ Estrutura do banco de dados

A estrutura das tabelas (sem nenhum dado pessoal) está documentada e disponível em
[`database/schema.sql`](database/schema.sql):

- `admins` — usuários do painel administrativo
- `guests` — convidados cadastrados
- `rsvps` — respostas de confirmação de presença
- `gifts` — lista de presentes
- `gift_clicks` — log simples de cliques no botão PIX (estatística, não confirma pagamento)

## 🔒 Segurança

- CSRF token em todos os formulários.
- Senhas de admin com `password_hash()` / `password_verify()`.
- Consultas SQL sempre via *prepared statements* (PDO).
- `config.php`, planilhas de convidados e uploads **não** são versionados (veja `.gitignore`).
- Delete/proteja `setup/install.php` após a instalação inicial.
- Ao publicar seu fork, **nunca** commite seu `config.php` com credenciais reais.

## 💛 Apoie novos projetos gratuitos

Este sistema é 100% gratuito e open-source. Se ele te ajudou a organizar sua festa e
você quiser incentivar a criação de novos projetos livres como este, uma contribuição
via PIX é muito bem-vinda (e totalmente opcional):

**Chave PIX:** `herminio.prieto@gmail.com`

## 🤝 Contribuindo

Pull requests são bem-vindos! Para mudanças maiores, abra uma issue primeiro para
conversarmos sobre a proposta.

## 📄 Licença

Distribuído sob a licença MIT — veja [`LICENSE`](LICENSE) para mais detalhes.
