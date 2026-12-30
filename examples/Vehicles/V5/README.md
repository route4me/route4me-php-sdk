# Vehicle and profile examples

Install the SDK dependencies with Composer and set `ROUTE4ME_API_KEY` in your environment. From the repository root, run `php examples/Vehicles/V5/<script>` followed by the arguments below. Use vehicle, member, and profile IDs from your own account. Quote arguments containing spaces.

| Script | Arguments | Operation |
| --- | --- | --- |
| GetVehicleLocations.php | `VEHICLE_ID [VEHICLE_ID ...]` | Read the latest locations for the listed vehicles. |
| GetVehicleTrack.php | `VEHICLE_ID` | Read `/tracking-history/vehicle/{vehicle_id}`. |
| SearchVehicles.php | `LATITUDE LONGITUDE VEHICLE_ID [VEHICLE_ID ...]` | Search by vehicle IDs and coordinates. |
| GetVehicleByLicensePlate.php | `LICENSE_PLATE` | Look up a vehicle by plate. |
| GetVehicleProfiles.php | none | Read the first page of profiles. |
| GetVehicleProfileById.php | `PROFILE_ID` | Read one vehicle profile. |
| CreateTemporaryVehicle.php | `VEHICLE_ID LICENSE_PLATE MEMBER_ID` | Assign the vehicle to the member for one hour. |
| ExecuteVehicleOrder.php | `VEHICLE_ID LATITUDE LONGITUDE` | Submit a vehicle order at the given coordinates. |
| CreateVehicleProfile.php | `PROFILE_NAME` | Create a profile using the dimensions, weight and maximum axle weight shown in the example. |
| UpdateVehicleProfile.php | `PROFILE_ID NEW_NAME` | Rename a profile. |
| DeleteVehicleProfile.php | `PROFILE_ID` | Delete the specified profile. |

Profile creation sends `height_unit`, `width_unit`, `length_unit`, `weight_unit`
and `max_weight_per_axle_unit`. These singular names specify the units regardless
of account defaults. The older public `*_units` properties remain available for
compatibility, but the API ignores those plural names.
