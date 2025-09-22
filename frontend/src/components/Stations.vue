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
                <select id="stationSelect" v-model="selectedOption">
                  <option v-for="option in stationsList" :key="option.value" :value="option.value">
                    {{ option.text }}
                  </option>
                </select>
            </template>
          </v-card>
        </v-col>
      </v-row>
    </div>
  </v-container>
</template>

<script lang="ts">
  import axios from 'axios';
  import { ref } from 'vue';

  const stationsList = ref('loading...');

  export default {
    name: "StationsSelectComponent",
    data() {
      return {
        stationsList: [],
        selectedOption: null,
      };
    },
//    emits: ['data-loaded'],
    async mounted() {
        try {
            const response = await axios.get('http://localhost:8000/api/stations');
            this.stationsList = response.data;
            console.log('Stations loaded:', this.stationsList);

        } catch (error) {
            console.error('Error loading stations:', error);
        }
        //this.$emit('data-loaded', this.StationsList);}
    },
  };
</script>