# ComfortRoom — MVP acceptance criteria

Story IDs refer to [requirements.md](requirements.md#3-user-stories--mvp). Related stories share a set of acceptance criteria.

## Story: Find a suitable room

**Stories covered:** US-01, US-05, US-06, US-07, US-11, US-12

As a student or teacher,  
I want to find rooms that meet my time, seating, and equipment needs,  
so that I can choose a room I can use.

### Acceptance Criteria (Definition of Done)

- The user can enter a fixed start and end time, a minimum number of seats, and required equipment.
- For a search from 10:00 to 11:00 for 20 seats and a projector, a room booked from 10:30 to 11:00 is excluded. A free room with exactly 20 seats and a projector qualifies. A free room with 19 seats or without a projector is excluded.
- If the user asks for one hour between 13:00 and 16:00, each recommended room shows a free one-hour slot entirely within that period. A room with only 45 continuous minutes free is excluded.
- Required fields are identifiable. If the end time is before the start time, the form identifies that error. If a valid search returns no eligible rooms, the page shows a no-match message.

## Story: Rank rooms according to my preferences

**Stories covered:** US-02, US-08, US-09, US-10, US-26, US-27

As a student or teacher,  
I want eligible rooms ranked by the conditions that matter to me,  
so that I can choose the best fit for my activity.

### Acceptance Criteria (Definition of Done)

- The user can search without signing in or entering preferences. The system uses its default profiles and weights and shows the final score of each eligible room, ordered highest to lowest.
- The user can compare two individual criteria on the Saaty scale. For example, when the user sets noise as 5 on the scale compared with light, the ranking uses the weights calculated from that comparison. For a known set of criterion scores and comparisons, each final score matches the expected calculation.
- The user can adjust the desired profile for an environmental criterion. With a fixed temperature reading of 21°C, changing the preferred range changes its criterion score when the two profiles rate 21°C differently. Both scores match their respective profiles.

## Story: Monitor the room data

**Stories covered:** US-03, US-13, US-14, US-15

As an administrator,  
I want to inspect a room’s readings, facilities, and bookings,  
so that I can check the data behind the recommendations.

### Acceptance Criteria (Definition of Done)

- When the administrator selects a room and date range, the charts show that room’s temperature, CO₂, sound, and humidity readings for that period.
- A known reporting interruption is shown for the correct sensor and time range under the agreed gap rule. Missing values appear as missing data.
- The facilities shown for a selected room match its source record. A known booking appears with the correct room, start time, and end time when the administrator selects the period it falls within.

## Story: Use ComfortRoom from another program

**Stories covered:** US-04, US-16, US-17, US-18, US-19, US-25, US-28

As a developer,  
I want to retrieve room data and rankings through documented APIs,  
so that another program can use them.

### Acceptance Criteria (Definition of Done)

- API1 returns readings for a requested period, facilities for a requested room, and calendar events for a requested period. The calls work without a token. The readings include temperature, CO₂, sound, and humidity where records exist.
- For a calendar event whose source record contains attendee details, the public response shows the room and event times and leaves out those details.
- API2 accepts a time slot, room requirements, and optional preferences without a token. It uses the defaults when preferences are omitted. Using the same data and inputs, repeated requests through API2 and the website return the same scores and room order.
- The Developers tab opens Swagger or equivalent open-source documentation showing what requests each API accepts and what it returns.

## Story: Check where the room data comes from

**Stories covered:** US-20, US-21, US-22, US-23, US-24

As a project team member,  
I want to verify live readings and load replacement room data,  
so that I can check that each room uses the correct records.

### Acceptance Criteria (Definition of Done)

- After the Arduino sends temperature and humidity readings, both are retrievable from the Raspberry Pi database with the correct room ID, measurement, timestamp, value, and unit. Their source is distinguishable from a simulated reading.
- After loading a compatible facilities file that changes one room from 20 seats to 19, that room drops out of a search requiring 20 seats. Its sensor and calendar records still refer to the same room.
- After loading a compatible calendar file with a new booking for one room, an overlapping search excludes that room. A second eligible room without a booking still appears.

Use the agreed scoring profiles, weights, and sensor gap rule for test examples. The scoring window and how to handle missing calendar coverage are open questions in the requirements.
