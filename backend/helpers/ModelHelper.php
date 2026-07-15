<?php

class ModelHelper
{
    public static function mapRow(array $row): array
    {
        if (isset($row['id'])) {
            $row['_id'] = (string) $row['id'];
            unset($row['id']);
        }

        if (isset($row['created_at'])) {
            $row['createdAt'] = $row['created_at'];
            unset($row['created_at']);
        }
        if (isset($row['updated_at'])) {
            $row['updatedAt'] = $row['updated_at'];
            unset($row['updated_at']);
        }

        if (isset($row['expiry_date'])) {
            $row['expiryDate'] = $row['expiry_date'];
            unset($row['expiry_date']);
        }
        if (isset($row['hazard_level'])) {
            $row['hazardLevel'] = $row['hazard_level'];
            unset($row['hazard_level']);
        }
        if (isset($row['reset_password_expire'])) {
            $row['resetPasswordExpire'] = $row['reset_password_expire'];
            unset($row['reset_password_expire']);
        }

        if (isset($row['is_irrigation_on'])) {
            $row['isIrrigationOn'] = (bool) $row['is_irrigation_on'];
            unset($row['is_irrigation_on']);
        }

        if (isset($row['auto_mode'])) {
            $row['autoMode'] = (bool) $row['auto_mode'];
            unset($row['auto_mode']);
        }

        if (isset($row['total_water_usage'])) {
            $row['totalWaterUsage'] = (float) $row['total_water_usage'];
            unset($row['total_water_usage']);
        }

        if (isset($row['last_run_duration'])) {
            $row['lastRunDuration'] = (int) $row['last_run_duration'];
            unset($row['last_run_duration']);
        }

        if (isset($row['created_by'])) {
            $row['createdBy'] = $row['created_by'];
            unset($row['created_by']);
        }

        if (isset($row['action_type'])) {
            $row['actionType'] = $row['action_type'];
            unset($row['action_type']);
        }

        if (isset($row['entity_id'])) {
            $row['entityId'] = $row['entity_id'];
            unset($row['entity_id']);
        }

        return $row;
    }

    public static function mapRows(array $rows): array
    {
        return array_map([self::class, 'mapRow'], $rows);
    }
}
