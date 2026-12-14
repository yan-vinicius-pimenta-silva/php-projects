# Turno

Quadro pessoal de chamados de TI em PHP e SQLite. Cadastre uma conta, registre um incidente e atualize a fila conforme o atendimento avança. Cada conta tem seus próprios chamados, com busca, filtros e priorização automática.

## Rodar localmente

Requisitos: PHP 8.1+ e a extensão PDO SQLite habilitada. Na pasta `turno`:

```bash
php -S 127.0.0.1:8080 -t public
```

Abra [http://127.0.0.1:8080](http://127.0.0.1:8080), crie uma conta e adicione o primeiro chamado.

O banco é criado em `data/turno.sqlite`, fora da raiz pública. A pasta precisa ter permissão de escrita para o processo do PHP. O fluxo de atendimento permite iniciar, resolver e reabrir chamados. As consultas usam PDO, as senhas são salvas com hash e os formulários alteram dados via POST com token de sessão.
