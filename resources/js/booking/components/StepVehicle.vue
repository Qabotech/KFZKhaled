<script setup lang="ts">
import { useBooking } from '../useBooking';
import { isValidPlate, normalizePlate } from '../validation';
import type { FieldErrors } from '../types';

defineProps<{ errors: FieldErrors }>();

const { state } = useBooking();

function tidyPlate(): void {
    if (isValidPlate(state.vehicle.plate)) {
        state.vehicle.plate = normalizePlate(state.vehicle.plate);
    }
}
</script>

<template>
    <fieldset class="booking-fieldset">
        <legend class="booking-legend">Ihr Fahrzeug</legend>

        <div class="booking-field">
            <label for="vehicle-plate" class="booking-label">Kennzeichen <span aria-hidden="true">*</span></label>
            <input
                id="vehicle-plate"
                v-model="state.vehicle.plate"
                class="booking-input booking-input--plate"
                type="text"
                inputmode="text"
                autocapitalize="characters"
                autocomplete="off"
                spellcheck="false"
                maxlength="15"
                placeholder="ESW-AB 123"
                required
                :aria-invalid="errors.vehicle_plate ? 'true' : undefined"
                aria-describedby="vehicle-plate-hint vehicle-plate-error"
                @blur="tidyPlate"
            >
            <p id="vehicle-plate-hint" class="booking-hint">Format: Ort-Buchstaben Zahl, z. B. ESW-AB 123 oder ESW-AB 1234 (E/H-Kennzeichen möglich)</p>
            <p v-if="errors.vehicle_plate" id="vehicle-plate-error" class="booking-error">{{ errors.vehicle_plate }}</p>
        </div>

        <div class="booking-field">
            <label for="vehicle-make" class="booking-label">Marke <span aria-hidden="true">*</span></label>
            <input
                id="vehicle-make"
                v-model="state.vehicle.make"
                class="booking-input"
                type="text"
                maxlength="60"
                placeholder="z. B. VW"
                required
                :aria-invalid="errors.vehicle_make ? 'true' : undefined"
                aria-describedby="vehicle-make-error"
            >
            <p v-if="errors.vehicle_make" id="vehicle-make-error" class="booking-error">{{ errors.vehicle_make }}</p>
        </div>

        <div class="booking-field">
            <label for="vehicle-model" class="booking-label">Modell <span class="booking-optional">(optional)</span></label>
            <input
                id="vehicle-model"
                v-model="state.vehicle.model"
                class="booking-input"
                type="text"
                maxlength="60"
                placeholder="z. B. Golf"
                :aria-invalid="errors.vehicle_model ? 'true' : undefined"
                aria-describedby="vehicle-model-error"
            >
            <p v-if="errors.vehicle_model" id="vehicle-model-error" class="booking-error">{{ errors.vehicle_model }}</p>
        </div>

        <div class="booking-field">
            <label for="vehicle-mileage" class="booking-label">Kilometerstand <span class="booking-optional">(optional)</span></label>
            <input
                id="vehicle-mileage"
                v-model="state.vehicle.mileage"
                class="booking-input"
                type="text"
                inputmode="numeric"
                autocomplete="off"
                maxlength="15"
                placeholder="z. B. 123456"
                :aria-invalid="errors.vehicle_mileage ? 'true' : undefined"
                aria-describedby="vehicle-mileage-hint vehicle-mileage-error"
            >
            <p id="vehicle-mileage-hint" class="booking-hint">Ungefährer Stand in km genügt.</p>
            <p v-if="errors.vehicle_mileage" id="vehicle-mileage-error" class="booking-error">{{ errors.vehicle_mileage }}</p>
        </div>

        <div class="booking-field">
            <label for="vehicle-notes" class="booking-label">Anmerkungen <span class="booking-optional">(optional)</span></label>
            <textarea
                id="vehicle-notes"
                v-model="state.contact.notes"
                class="booking-input booking-textarea"
                rows="4"
                maxlength="1000"
                placeholder="z. B. Geräusche, Warnleuchten, Wünsche"
                :aria-invalid="errors.notes ? 'true' : undefined"
                aria-describedby="vehicle-notes-error"
            ></textarea>
            <p v-if="errors.notes" id="vehicle-notes-error" class="booking-error">{{ errors.notes }}</p>
        </div>
    </fieldset>
</template>
