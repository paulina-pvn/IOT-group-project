# ComfortRoom system architecture

 The [MVP requirements](requirements.md) and [assignment checklist](assigment_checklist.md) define the scope. The [class diagram](../project-deliverable/class-diagram/class-diagram.md) describes the domain model.

## Components and responsibilities

| Component | Responsibility |
|---|---|
| Grove sensors and Arduino | Read available environmental measurements in the instrumented room and send them to the Raspberry Pi. |
| Raspberry Pi gateway | Receive readings from the Arduino, associate them with the configured room, and submit them to the backend for storage. Load facilities and calendar data from configurable sources. |
| PHP backend | Validate and store incoming readings, serve API1 and API2, and invoke the decision engine for room searches. For the demo, run it alongside the gateway and database on the Pi, subject to team confirmation. |
| Database and calendar source | Store sensor readings and room facilities in the Pi database. Supply room bookings from the configured calendar data. Use the same room IDs for all three inputs. |
| Decision engine | Filter rooms by availability, seating capacity, and required equipment. Score eligible rooms using desired environmental profiles and weights derived from the user's Saaty comparisons, or defaults. Return scores and ranks, with a matching free slot for flexible searches. |
| Website | UI1 collects search inputs, displays rankings, and links to API documentation. UI2 displays sensor history, reporting gaps, room facilities, and calendar events. |

```mermaid
flowchart TD
    Sensors["Grove sensors"] -->|A| Arduino
    Arduino -->|B| Pi["Raspberry Pi gateway"]
    Facilities["Facilities source"] -->|C| Pi
    Calendar["Calendar source"] -->|D| Pi
    Pi -->|Data ingestion| Backend["PHP backend"]
    Backend --- DB["Sensor and facilities database"]
    Backend --- Ranking["Decision engine"]
    Finder["UI1 room finder"] -->|E via API2| Backend
    Admin["UI2 administrator view"] -->|E via API1| Backend
```

Arrows into the backend from UI1 and UI2 show who initiates each request. The backend returns a response to each caller. Third-party clients can call both public APIs.

## Website and REST APIs

| Client | Sends | Receives |
|---|---|---|
| UI1 via API2 | A fixed time slot or a flexible window and duration, minimum seats, required equipment, and optional Saaty comparisons and desired profiles. | Eligible rooms in ranked order, their scores, and a matching free slot for flexible searches. An empty result means no rooms meet the requirements. Invalid input gets a validation error. |
| UI2 via API1 | A room and, for readings and calendar data, a time range. The sensor view can request a particular measurement. | Sensor history for charts and reporting gaps, room facilities, and calendar availability. Public calendar data provides room and time while keeping attendee details private. |

API1 and API2 are public and callable without a token in the MVP. The Developers tab in UI1 links to their OpenAPI documentation. The Pi's measurement submission is a separate backend operation. Both website and external ranking requests use the same decision engine, so identical inputs and data produce the same scores and order.

For example, a fixed-time search asks for a room from 14:00 to 15:00 with at least 20 seats and a projector. API2 returns available rooms in score order using default preferences, or an empty result if none qualifies. The frontend and backend owners will agree on the route, HTTP method, JSON fields, error responses, and whether browser code or server-side PHP makes the calls in [issue #8](https://github.com/paulina-pvn/IOT-group-project/issues/8).

## Communication protocols

| Link | Choice | Justification and status |
|---|---|---|
| **A · Sensors to Arduino** | Use each module's native interface. Use I²C for compatible digital modules and an analog input for analog-output modules. | Match the interface to the actual sensor. Compatible I²C modules can share a bus when their addresses allow it. Analog modules need an input that can sample their voltage. Confirm the interfaces against the kit inventory in [#9](https://github.com/paulina-pvn/IOT-group-project/issues/9). |
| **B · Arduino to Raspberry Pi** | USB serial for the demo. | A wired point-to-point connection lets the Pi receive readings and makes it easy to inspect the data during testing. The hardware team should confirm board support, cabling, and any assignment constraint in [#11](https://github.com/paulina-pvn/IOT-group-project/issues/11). |
| **C · Facilities source to Pi** | Read a configurable local JSON file for the demo. Use HTTPS GET if a deployment hosts the JSON remotely. | The supplied facilities data is JSON. A local file makes the demo reproducible. A configured HTTPS URL lets another deployment supply the same dataset format remotely. Proposed for team review. |
| **D · Calendar source to Pi** | Read a configurable local JSON calendar export or generated fixture for the demo. Use HTTPS GET if a deployment hosts the compatible export remotely. | A fixed fixture gives reproducible availability tests. A remote source can use the same import path once it provides the agreed room IDs and event times. JSON is the proposed demo exchange format. Confirm the format and the source's coverage before relying on it for live availability. |
| **E · REST clients to backend** | REST over HTTPS with JSON in deployment. Local development may use HTTP. | The brief specifies REST. Request and response exchanges fit room searches and monitoring queries, and OpenAPI documents the interface for the website and third-party clients. |

The Pi-to-backend ingestion link is separate from the assignment's A–E links. For the co-located demo, the proposal is a local HTTP request carrying JSON to the ingestion endpoint tracked in [#8](https://github.com/paulina-pvn/IOT-group-project/issues/8). Coordinate the exact reading format and integration with [#11](https://github.com/paulina-pvn/IOT-group-project/issues/11) and [#13](https://github.com/paulina-pvn/IOT-group-project/issues/13).

## Verify the design

- Trace a temperature and humidity reading from the Arduino through the Pi into the database and back out through API1 and UI2. A reading retains its room ID, measurement type, timestamp, value, unit, and live or simulated source. A gap in readings stays visible.
- Run the same room search in UI1 and through API2 with the same input data and preferences. Compare the room order and scores.
- Test the facilities and calendar imports using the same room IDs as the readings. Check fixed and flexible availability and verify that public calendar responses omit attendee details.

Sensor gap thresholds, scoring windows, and default weights still need to follow the requirements and the ranking design in [#7](https://github.com/paulina-pvn/IOT-group-project/issues/7).
