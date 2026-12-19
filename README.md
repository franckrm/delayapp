# DelayApp

Site para resolver questões de concurso. Administradores mantêm o banco público; usuários respondem com correção na hora, acompanham o desempenho e criam as próprias questões.

Laravel 12, React 19 (Inertia, TypeScript, shadcn/ui), PostgreSQL 17, Redis e Docker.

## Começar

Requer Docker com Compose e `make`.

```bash
make setup   # cria o .env com chave e senha de banco aleatórias
make up      # constrói e sobe em http://localhost:8090
make demo    # opcional: contas e questões de exemplo
```

`make demo` cria `admin@example.com` e `aluno@example.com`, ambas com a senha `password`. O comando não roda com `APP_ENV=production`.

Para usar outra porta, altere `APP_PORT` e `APP_URL` no `.env`.

## Administradores

A pessoa se cadastra no site e depois recebe o acesso:

```bash
make admin EMAIL=pessoa@exemplo.com
```

## Desenvolvimento

```bash
make dev     # hot reload, na mesma porta; Postgres em 127.0.0.1:5440
make test    # testes, no banco isolado delayapp_test
make lint    # Pint, Prettier, TypeScript e ESLint
make up      # volta para as imagens de produção
```

`make dev` e `make up` usam o mesmo banco de dados.

## Regras de negócio

| Situação da questão | Quem vê e responde | Quem edita |
| --- | --- | --- |
| Privada | Autor | Autor |
| Em análise | Autor e administradores | Autor e administradores |
| Publicada | Todos | Administradores |
| Recusada | Autor e administradores | Autor e administradores |

- O gabarito e o comentário só chegam ao navegador depois da resposta.
- Se o gabarito de uma questão mudar, as respostas anteriores são recorrigidas.
- Ao excluir a conta, as questões publicadas permanecem sem autor; as demais são apagadas.

## Publicar em um servidor

1. No `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` com `https://` e `SESSION_SECURE_COOKIE=true`.
2. Configure `MAIL_*` com um SMTP real. O padrão (`MAIL_MAILER=log`) só grava os e-mails no log, então a redefinição de senha não chega ao usuário.
3. Coloque um proxy com TLS na frente da porta `APP_PORT` e configure `trustProxies` em `bootstrap/app.php` com o endereço dele.
4. `make up` e, na primeira vez, `docker compose exec app php artisan db:seed --force` para cadastrar disciplinas e bancas.
5. Agende backups do Postgres (`pg_dump`).

As migrações rodam quando o container `app` sobe. Com mais de uma réplica, mova esse passo para o deploy.
# delayapp
