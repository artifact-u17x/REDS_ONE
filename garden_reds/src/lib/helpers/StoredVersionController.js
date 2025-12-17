import { gardenDb } from './GardenDatabase';

export class StoredVersionController {

  constructor() {
    this.db = gardenDb;
  }

  async getCurrentVersion() {
    // Get the current version from the settings table
    const setting = await this.db.settings.get('current_version');
    return setting ? setting.value : 0; // Return 0 if the currentVersion is not set
  }

  async getDataForCurrentVersion() {
    // Get the current version number
    const currentVersion = await this.getCurrentVersion();
  
    // Retrieve the GeoJSON data for the current version
    const data = await this.db.versions.where('version').equals(currentVersion).first();
    return data ? data.data : null; // Return the GeoJSON data if found, otherwise null
  }

  async addVersion(geoJsonData) {
    // Get the current version
    const currentVersion = await this.getCurrentVersion();

    // Start a transaction to update the database
    await this.db.transaction('rw', this.db.settings, this.db.versions, async () => {
      // Delete all versions that come after the current version
      await this.db.versions.where('version').above(currentVersion).delete();

      // Increment the current version
      const newVersion = currentVersion + 1;
      // Update the current version in the settings table
      await this.db.settings.put({ key: 'current_version', value: newVersion });
      // Add the new version
      await this.db.versions.add({ version: newVersion, data: geoJsonData, created_at: new Date().toUTCString() });
    });
  }

  async undo() {
    const currentVersion = await this.getCurrentVersion();
    if (currentVersion > -1) {
      // Decrement the current version
      await this.db.settings.put({ key: 'current_version', value: currentVersion - 1 });
    }
  }

  async redo() {
    const currentVersion = await this.getCurrentVersion();
    const maxVersion = await this.db.versions.orderBy('version').last();
    if (currentVersion < maxVersion.version) {
      // Increment the current version
      await this.db.settings.put({ key: 'current_version', value: currentVersion + 1 });
    }
  }

  async previousVersionExists() {
    const currentVersion = await this.getCurrentVersion();
    return currentVersion > 0;
  }

  async nextVersionExists() {
    const currentVersion = await this.getCurrentVersion();
    const maxVersion = await this.db.versions.orderBy('version').last();
    return maxVersion && currentVersion < maxVersion.version;
  }

  async clearVersions() {
    
    await this.db.transaction('rw', this.db.settings, this.db.versions, async () => {
      await this.db.settings.put({ key: 'current_version', value: 0 });
      await this.db.versions.clear();
    });
  }

}

export default StoredVersionController;
