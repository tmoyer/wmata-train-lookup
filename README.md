This is the basic setup for the a Vue3 interface backed by a Symfony REST API.

To setup your local instance, run `./setup.sh`. This command will build the local docker images, install php and npm dependencies, and start the containers.

After that, you should be able to navigate to localhost:3000 and see changes you make live. The API will be available at localhost:8000.

The Symfony based PHP code can be found in `/backend`:
- Symfony Documentation: https://symfony.com/doc/current/index.html
- An example REST Controller can be found in `backend/src/Controller/HelloWorldController.php`

The Vue3 code can be found in `/frontend`:
- Vue3 Documentation: https://vuejs.org/guide/introduction.html
- An example Component can be found in `frontend/src/components/HelloWorld.vue`
- The Component uses `axios` to call the REST Controller defined in Symfony


**Metro Train Arrival Info app - Basic Service Overview**

Expected Usage: Any user can select a metro train station to get information about when to upcoming train times at that station.

Dependencies: This depends on the WMATA API to return data. It uses Symfony to pull in data from the API and then passes that to the Vue3 frontend.

Constraints: to improve performance we cache the list of stations for 12 hours, and the train arrivals data per station for 15 seconds.

Performance: the app should respond in 2 seconds. Use of Varnish cache should be implemented to help with performance especially if there is potential for hundreds or thousands of simultaneous reqeusts.

Security: if this were to be used in production stricter security should be considered to ensure the backend is only accessible to the Vue3 frontend, such as implementing authentication.

**Data Types:**
- Stations: JSON list of WMATA stations from the WMATA API. This is converted to an array of options that consists of:
```
    [station code]/[value in Vue]
    [station name]/[text in Vue]
```

- Station Arrivals Info: JSON list from the WMATA API of train arrival predictions. All prediction information is passed to Vue. These elements of each predictions are used in the Vue frontend:
    * DestinationName - full name of the destination station.
    * Line - Two-letter abbreviation for the line.
    * Min - (numerical minutes until the next train, ARR (arriving), BRD (boarding), ---, or empty.

**High Level Architecture**
```
+--------------+         +-------------------+         +----------------+
|   Vue 3 App  |  HTTPS  |  Symfony Backend  |  HTTPS  |   WMATA API  	 |
| (Vite/axios) +-------->+ (API Adapter/BFF) +-------->+ (Transit data) |
|              |         |+ Cache (PSR-6/16) |         |                |
+-------+------+         +----------+--------+         +----------------+
        ^                           |
        |                           | (App/Edge e.g. Varnish/HTTP caching)
        +---------------------------+
```
