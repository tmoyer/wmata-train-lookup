<template>
  <v-container class="fill-height" max-width="900">
    <div>
      <v-row>
        <v-col cols="12">
          <v-card
            class="py-4"
            color="surface-variant"
            image="https://cdn.vuetifyjs.com/docs/images/one/create/feature.png"
            rounded="lg"
            variant="tonal"
          >
            <template #title>
              <label for="stationSelect" class="text-h5 font-weight-bold">
                Choose a Station:
              </label>
                <select id="stationSelect" v-model="selectedOption" @change="fetchStationData" class="form-select">
                  <option disabled value="">
                    Select an option
                  </option>
                  <option v-for="option in sortedStationsList" :key="option.value" :value="option.value">
                    {{ option.text }}
                  </option>
                </select>
            </template>
            <div v-if="stationError" class="error-message">
            ⚠️ Ooops, looks like we're having trouble getting train times. Please try again.
            </div>
            <div v-else-if="stationData">
                <h5 style="margin-top: 2rem;" class="mx-3">Upcoming Trains for {{ selectedStation ? selectedStation.text : selectedOption }}</h5>
                <table v-if="stationData.length != 0" class="table table-striped">
                <thead>
                  <tr>
                    <th scope="col">Destination (Line)</th>
                    <th scope="col">Arrival Time</th>
                  </tr>
                </thead>
                    <tbody>
                  <tr v-for="item in filteredStationData" :key="item.id">
                    <td>{{ item.DestinationName }} ({{ lineNames[item.Line] || item.Line }} Line)</td>
                    <td>{{ formatArrivalTime(item.Min) }}</td>
                  </tr>
                </tbody>
                </table>
            </div>
            <div v-else-if="!stationData && !stationError" class="info-message">
                <p>No data available for this station. Please select another station to see upcoming trains.</p>
            </div>

            <div v-else="errorMessage" class="error-message">
                <p>Please select a station to see upcoming trains. {{ errorMessage }}</p>
            </div>
          </v-card>
        </v-col>
      </v-row>
    </div>
  </v-container>
</template>

<script lang="ts">
  import axios from 'axios';
  import { ref } from 'vue';
  const backendUrl = import.meta.env.VITE_BACKEND_URL || 'http://localhost:8000';
const lineNames = {
    'RD': 'Red',
    'OR': 'Orange',
    'BL': 'Blue',
    'YL': 'Yellow',
    'GR': 'Green',
    'SV': 'Silver',
};

  export default {
    name: "StationsSelectComponent",
    data() {
      return {
        stationsList: [],
        selectedOption: "",
        stationData: null,
        lineNames,
      };
    },
//    emits: ['data-loaded'],
    async mounted() {
        try {
            const response = await axios.get(`${backendUrl}/api/stations`);
            this.stationsList = response.data;
            console.log('Stations loaded:', this.stationsList);

        } catch (error) {
            console.error('Error loading stations:', error);
        }
        //this.$emit('data-loaded', this.StationsList);}
    },
    computed: {
        sortedStationsList() {
            return Array.isArray(this.stationsList)
            ? [...this.stationsList].sort((a, b) => a.text.localeCompare(b.text))
            : [];
        },
        selectedStation() {
            // Find the station object whose value matches selectedOption
            return this.sortedStationsList.find(
            option => option.value === this.selectedOption
            );
        },
        stationError() {
            return this.stationData && this.stationData.error ? this.stationData.error : "";
        },
        filteredStationData() {
            return this.stationData
            ? this.stationData.filter(item => item.DestinationName !== 'No Passenger')
            : [];
        },
    },
    methods: {
        formatArrivalTime(min) {
            if (!min || min === "---") return "no info";
            if (min === "BRD") return "Boarding";
            if (min === "ARR") return "Arriving";
            return /^\d+$/.test(min) ? `${min} minutes` : min;
        },
        async fetchStationData() {
            if (!this.selectedOption) {
                this.stationData = null;
                return;
            }
            try {
                const response = await axios.get(`${backendUrl}/api/station/${this.selectedOption}`);
                this.stationData = response.data;
                //console.log(this.stationData);
                if (this.stationData && this.stationData.error) {
                    this.stationError = this.stationData.error;
                }

            } catch (error) {
                console.error('Error fetching station data:', error);
                this.stationData = { error: "Could not fetch data." };
            }
        }
    }
};
</script>