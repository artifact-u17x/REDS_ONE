<script>
    import { onMount } from 'svelte';
    import { getSetting, setSetting } from '$lib/helpers/GardenDatabase';
    
  
    async function checkAndSyncData() {
      
        // Check for unsynced mapData and attempt to sync if the connection is available
      const unsyncedItems = await db.items.where({ synced: false }).toArray();
      
      if (unsyncedItems.length > 0) {
        // Attempt to sync data with the server here
        // For example, using fetch API to send data to the server
        // If successful, update the 'synced' flag in the database
      }
    }
  
    // Run checkAndSyncData every minute
    onMount(() => {
      const interval = setInterval(checkAndSyncData, 60000);
      return () => clearInterval(interval); // Cleanup on component destroy
    });

</script>