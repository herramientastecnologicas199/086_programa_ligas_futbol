# Plataforma de liga

Sistema privado para organizar campeonatos de fútbol. Los datos de los jugadores, incluida la cédula, quedan en una base SQLite de este equipo. No hay registro público ni links abiertos para dirigentes.

## Cómo abrirlo

En Windows, con XAMPP instalado, haz doble clic en `iniciar.bat`.

Abre [http://localhost:8080](http://localhost:8080).

Si el puerto 8080 está ocupado, cambia ese número dentro de `iniciar.bat`.

La carpeta pública es `public`. No publiques la carpeta del proyecto completa: la base y las fotos están fuera de `public`.

## Cuentas de demostración

La base nueva ya trae dos torneos, nóminas, carnés, fixture, resultados, tarjetas y sanciones:

| Usuario | Clave | Qué ve |
| --- | --- | --- |
| `admin` | `Admin123!` | Todo |
| `carla` | `Carla2026` | Nóminas, verificación y carnés |
| `mesa` | `Mesa2026` | Resultados, sanciones y estadísticas |
| `pnorte` | `Norte2026` | Nómina de Deportivo Norte |
| `msur` | `Sur2026` | Nómina de Real del Sur |

Las cédulas del ejemplo empiezan en `8000001001` y son inventadas.

## Roles

El administrador crea el usuario y la clave. Solo él puede cambiar las claves desde Usuarios. Al entrar, cada persona ve solo sus módulos.

| Rol | Para qué sirve |
| --- | --- |
| Administrador | Torneos, equipos, usuarios, nóminas, carnés, fixture, partidos, sanciones y estadísticas |
| Inscripciones y calificaciones | Nóminas, verificación de jugadores y carnés |
| Resultados y sanciones | Marcador, goles, tarjetas y sanciones |
| Dirigente | Nómina de los equipos que el administrador le asigne, sus carnés, el fixture y la tabla |

La cédula completa la ven el administrador, inscripciones y el dirigente de ese equipo. En resultados el documento sale enmascarado.

## Uso de un campeonato

1. Crear el torneo y los equipos.
2. Crear el usuario de cada dirigente y marcar sus equipos. También se pueden crear usuarios de inscripciones y de resultados.
3. El dirigente inscribe jugadores. Inscripciones verifica la cédula.
4. En Carnés se imprimen los habilitados.
5. En Fixture se genera todos contra todos (una vuelta o ida y vuelta) o eliminación directa: previa, octavos, cuartos, semifinal, final y tercer puesto. También se puede agregar un partido a mano.
6. En Partidos se carga el marcador, los goles, las asistencias y las tarjetas.
7. Estadísticas arma la tabla, los goleadores y las tarjetas. La tabla solo suma los partidos de liga.

Una sanción activa descuenta una fecha cada vez que el equipo juega un partido.

## Copia de seguridad

Copia estos archivos cuando el programa esté cerrado:

- `database/liga.sqlite`
- `storage/uploads`

Con eso se recuperan los campeonatos, las cédulas y las fotos.
