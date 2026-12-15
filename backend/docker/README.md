# FabLab on Docker

Everything needed to run FabLab as three containers: `fablab-app` (Apache +
PHP), `fablab-scheduler` and `fablab-db` (MySQL).

**Full guide: [../docs/DockerDeployment.md](../docs/DockerDeployment.md)**

## Quick start (Linux server with Docker and Compose v2)

```bash
cd backend/docker                # backend/ is the folder with artisan in it
./fablab.sh install              # settings, image, containers, first admin
```

Then open the address it prints. `./fablab.sh help` lists every other command:
`status`, `logs`, `restart`, `update`, `backup`, `restore`, `import-db`,
`create-user`, `set-admin-email` and more.

All settings live in `docker/.env`, the one settings file: `compose.yaml` takes
its own values from it, and both PHP containers get every line of it. `install`
writes it from `.env.example`, or keeps one you saved there first. Apply changes
with `./fablab.sh restart`.
