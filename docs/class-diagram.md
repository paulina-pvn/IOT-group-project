# Class Diagram — ComfortRoom

The diagram describes the domain model. The [system architecture](../../docs/system-architecture.md) describes the components, APIs, and communication links.

```mermaid
classDiagram
    direction LR

    class Preferences {
        +resetToDefault()
    }
    class PairwiseComparison {
        +criterionA: Criterion
        +criterionB: Criterion
        +saatyValue: float
    }
    class DesiredProfile {
        +lowerLimit: float
        +optimumLow: float
        +optimumHigh: float
        +upperLimit: float
        +toCompliance(value) float
    }
    class Criterion {
        +name: String
        +unit: String
        +regulationSource: String
    }
    Preferences "1" *-- "*" PairwiseComparison
    Preferences "1" *-- "*" DesiredProfile : overrides
    Criterion "1" --> "1" DesiredProfile : default profile
    DesiredProfile "*" --> "1" Criterion
    PairwiseComparison "*" --> "1" Criterion : compares A
    PairwiseComparison "*" --> "1" Criterion : compares B

    class Room {
        +id: String
        +name: String
        +meets(needs) bool
        +isFree(slot) bool
        +averageValues(window) Map
    }
    class Facilities {
        +videoprojector: bool
        +seatingCapacity: int
        +computers: int
        +robotsForTraining: int
    }
    class SensorNode {
        +id: String
    }
    class Sensor {
        +id: String
        +lastSeen: DateTime
        +isConnected(referenceTime) bool
    }
    class Measurement {
        +timestamp: DateTime
        +value: float
        +unit: String
        +source: ReadingSource
    }
    class ReadingSource {
        <<enumeration>>
        LIVE
        SIMULATED
    }
    class CalendarEvent {
        +title: String
        +start: DateTime
        +end: DateTime
        +overlaps(slot) bool
    }
    Room "1" *-- "1" Facilities
    Room "1" *-- "0..1" SensorNode
    Room "1" *-- "*" Sensor
    SensorNode "0..1" --> "*" Sensor : supplies readings for
    Sensor "1" *-- "*" Measurement
    Sensor "*" --> "1" Criterion : measures
    Measurement ..> ReadingSource
    Room "1" -- "*" CalendarEvent

    class SearchRequest {
        +periodStart: DateTime
        +periodEnd: DateTime
        +slotDuration: int
        +needsVideoprojector: bool
        +minSeats: int
        +minComputers: int
        +minRobots: int
    }
    class RankingService {
        +rank(request) List
    }
    class MCDMMethod {
        <<interface>>
        +weights(comparisons) Map
        +score(compliance, weights) float
    }
    class AHP {
        +weights(comparisons) Map
        +consistencyRatio(comparisons) float
    }
    class RankingResult {
        +rank: int
        +score: float
        +freeSlotStart: DateTime
        +freeSlotEnd: DateTime
        +complianceByCriterion: Map
        +missingCriteria: List
    }
    class SyncStatus {
        +facilitiesSyncedAt: DateTime
        +calendarSyncedAt: DateTime
    }
    MCDMMethod <|.. AHP
    SearchRequest "1" *-- "0..1" Preferences : supplied for this search
    RankingService --> MCDMMethod
    RankingService ..> SearchRequest
    RankingService ..> Preferences
    RankingService ..> RankingResult : creates
    RankingResult "*" --> "1" Room
```

## Classes

| Class | Responsibility |
|---|---|
| `SearchRequest` | Holds the time window, facility filters, and optional search preferences. A fixed search needs the full requested slot. A flexible search also specifies the required duration. |
| `Preferences` | Holds the user's pairwise comparisons and desired profile overrides for one search. The decision engine uses defaults when preferences are omitted. |
| `PairwiseComparison` | Records a Saaty-scale comparison between two individual criteria, such as temperature and light. |
| `Criterion` / `DesiredProfile` | Identifies a measured condition and defines how its value maps to a score. Each criterion has a default profile that a search can override. |
| `Room` / `Facilities` | Identify the room and record its seating capacity and equipment. Facility requirements filter the search results. |
| `SensorNode` | Represents the physical Arduino kit for a room, when present. The MVP demo has one instrumented room. |
| `Sensor` | Represents a monitored measurement type for a room, such as temperature or CO₂. It can have live or simulated readings. Its timestamps support reporting-gap detection. |
| `Measurement` | Records a value, timestamp, unit, and source (live or simulated). The associated sensor identifies the measurement type and room. Missing readings remain gaps. |
| `CalendarEvent` | Records a room booking and its time range. API1 exposes room and time information while keeping attendee details private. |
| `RankingService` | Checks availability and facilities, computes environmental scores from the applicable profiles, applies weights, and orders the eligible rooms. UI1 and API2 share this logic. |
| `MCDMMethod` / `AHP` | Define the scoring method. AHP derives weights from the pairwise comparisons and can compute their consistency ratio. |
| `RankingResult` | Links a room to its rank, score, and the matching free slot for a flexible search. It can also represent criterion scores and missing measurements for the decision engine. |
| `SyncStatus` | Records when facilities and calendar data were last successfully loaded. |

## Key design decisions

- **Public API access.** API1 and API2 are publicly accessible without a token under the MVP requirements. Students, teachers, administrators, and developers are application actors. The earlier account hierarchy, JWT, and saved preferences are outside this MVP revision.
- **Eligibility and ranking.** First find rooms that meet the calendar and facilities constraints. Then evaluate environmental conditions using the desired profiles and weights. The ranking design will settle the scoring window, the default ranges and weights, and how much data a room needs to receive a score.
- **Hardware is optional per room.** The instrumented room can receive live readings from its Arduino. Other demo rooms have simulated readings associated with their own room IDs and measurement types. A sensor reporting gap is derived from timestamps using a threshold and reference time to be agreed during monitoring design.
