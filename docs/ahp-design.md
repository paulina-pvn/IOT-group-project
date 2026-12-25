# ComfortRoom — AHP Decision Algorithm

## 1. Goal

Rank eligible university rooms according to environmental
conditions and the user's preferences.

## 2. Environmental criteria

The algorithm evaluates five criteria:

- Temperature (°C)
- Relative humidity (%)
- CO2 (ppm)
- Illuminance (lux)
- Sound level (dB)

Capacity and required equipment are eligibility filters,
not environmental suitability scores.

## 3. AHP method

User preferences are represented by Saaty pairwise
comparison matrices.

The algorithm:

1. Validates the comparison matrix.
2. Calculates criterion weights.
3. Calculates the consistency ratio.
4. Maps sensor measurements to suitability scores.
5. Derives relative room priorities.
6. Aggregates priorities to rank rooms.

## 4. Desired environmental profiles

Each profile contains:

[minimum, preferred minimum, preferred maximum, maximum]

Measurements inside the preferred range score 100.
Measurements outside the outer limits score 0.
Intermediate values are scored using linear interpolation.

Default thresholds must be justified using appropriate
standards or recommendations before final integration.

## 5. Important design decisions

- Missing measurements are not treated as zero.
- Rooms with missing required measurements are not ranked.
- If all rooms score zero for a criterion, they receive
  equal relative priority for that criterion.
- Room priorities are currently derived by normalizing
  suitability scores, rather than by explicit pairwise
  comparisons between room alternatives.
- All environmental readings currently used by the website
  are historical, not live sensor measurements.

## 6. Pending work

- Research and justify default environmental profiles.
- Finalize the AHP hierarchy.
- Decide how to align room-alternative comparisons with
  the professor's lecture examples.
- Validate complete ranking inputs and outputs.
- Connect the algorithm to Neon room data.
- Integrate with the REST ranking API and website.


## 7. Environmental profile references

The default profiles will be based on published
recommendations where applicable.

- Temperature: thermal comfort guidance; exact default range still to be justified.
- Humidity: EPA recommends approximately 30–50% relative humidity indoors.
- CO2: UK HSE identifies sustained levels above 1500 ppm as an indication of poor ventilation.
- Light: EN 12464-1 provides illuminance references for educational and reading activities.
- Noise: WHO provides classroom background-noise guidance around 35 dB LAeq.

Important considerations:

- Profile thresholds are scoring design choices, not necessarily legal or health limits.
- Lower CO2 and noise levels should generally receive better scores.
- Temperature and humidity can have preferred ranges.
- Lighting depends on the activity and measurement location.
- Sensor readings and reference measurements must use compatible units and methods.

References:
https://www.epa.gov/indoor-air-quality-iaq/care-your-air-guide-indoor-air-quality
https://www.hse.gov.uk/ventilation/using-co2-monitors.htm
https://www.hse.gov.uk/temperature/thermal/
https://dialux4.support-en.dial.de/support/solutions/articles/9000080381-standard-values-for-schools
https://iris.who.int/bitstream/handle/10665/326582/9789289013567-eng.pdf


## MVP implementation and validation

The ComfortRoom MVP uses an AHP-based hybrid ranking approach.

1. Users express the relative importance of environmental criteria using Saaty pairwise comparisons.
2. AHP geometric-mean weighting calculates criterion weights.
3. The consistency ratio checks whether the preference comparisons are sufficiently consistent.
4. Sensor readings are converted into suitability scores from 0 to 100 using desired environmental profiles.
5. Room suitability scores are normalized separately for each criterion.
6. The final room ranking is calculated as a weighted sum of these priorities.

Temperature, humidity, and light use preferred-range scoring.
CO2 and noise use lower-is-better scoring.

Room alternatives are not compared using discrete Saaty matrices
in the final MVP approach. This avoids artificial inconsistency
introduced when numerical sensor scores are rounded to Saaty values.

### Missing measurements

Rooms without all five required environmental measurements are
excluded from the ranking and should be identified as having
insufficient data.

### Database validation

The algorithm was tested using the five rooms retrieved from
Neon PostgreSQL.

All five rooms had complete environmental readings.

The resulting ranking, using equal criterion weights, was:

1. Room_1: 0.2707
2. Room_3: 0.2459
3. Room_5: 0.1842
4. Room_2: 0.1650
5. Room_4: 0.1342

These results use the latest available historical sensor readings
and illustrative environmental profiles. They do not represent
live environmental monitoring or validated safety assessments.