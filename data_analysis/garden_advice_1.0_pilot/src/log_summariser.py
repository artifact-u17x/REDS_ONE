import pandas as pd
import json
from collections import defaultdict


def analyze_garden_logs(input_file, output_file):
    # Read the CSV file
    df = pd.read_csv(input_file)

    # Get all unique GUIDs
    all_guids = set(df['GardenGUID'].dropna().unique())

    # Initialize a dictionary to store results for each user
    users = defaultdict(lambda: {
        'email_reported': False,
        'boundary_drawn': False,
        'features_metadata': False,
        'intro_completed': False,
        'skin_set': False,
        'patches_drawn': 0,
        'patches_described': 0,
        'sparrow_areas': 0,
        'human_model_starts': 0,
        'human_model_ends': 0,
        'sparrow_model_starts': 0,
        'sparrow_model_ends': 0,
        'failed_processes': set()  # Using set to avoid duplicates
    })

    # Track patches that were drawn and described
    drawn_patches = defaultdict(set)  # {user_id: {patch_markers}}
    described_patches = defaultdict(set)  # {user_id: {patch_markers}}

    # Track sparrow areas being drawn
    sparrow_areas_progress = defaultdict(lambda: {'drawn': False, 'metadata': False})

    # Keep track of which users did more than just initialize
    active_users = set()

    # Process each event
    for _, row in df.iterrows():
        user_id = row['GardenGUID']
        if not user_id:  # Skip empty user IDs
            continue

        event = row['Event']
        try:
            details = json.loads(row['Details']) if isinstance(row['Details'], str) and row['Details'] else {}
        except json.JSONDecodeError:
            details = {}

        # Events that indicate more than just initialization
        if event not in ['skin_set', 'app_map_opened', 'garden_initialised', '']:
            active_users.add(user_id)

        # Email reporting
        if event in ['submit_email_success', 'confirm_email_success']:
            users[user_id]['email_reported'] = True

        # Intro finished and map loaded
        if event in ['google_session_renewal_success']:
            users[user_id]['intro_completed'] = True

        # Skin set
        if event in ['skin_set']:
            users[user_id]['skin_set'] = True

        # Boundary drawing
        if event == 'draw_shape_success' and any(
                prev_row['Event'] == 'draw_shape_started' and
                'boundary' in json.loads(prev_row['Details']).get('layer', '')
                for _, prev_row in df[df['GardenGUID'] == user_id].iloc[:-1].iterrows()
        ):
            users[user_id]['boundary_drawn'] = True

        # Features metadata
        if event == 'layer_metadata_recorded' and isinstance(details, dict) and details.get('layer') == 'features':
            users[user_id]['features_metadata'] = True

        # Patches drawn and described
        if event == 'draw_shape_success' and any(
                prev_row['Event'] == 'draw_shape_started' and
                'patch' in json.loads(prev_row['Details']).get('layer', '')
                for _, prev_row in df[df['GardenGUID'] == user_id].iloc[:-1].iterrows()
        ):
            users[user_id]['patches_drawn'] += 1
            # Add a marker for this patch
            drawn_patches[user_id].add(len(drawn_patches[user_id]))

        if event == 'describe_patch_success':
            described_patches[user_id].add(len(described_patches[user_id]))

        # Sparrow observation areas
        if event == 'draw_shape_started' and details.get('layer') == 'sparrows':
            sparrow_areas_progress[user_id] = {'drawn': False, 'metadata': False}
        elif event == 'draw_shape_success' and sparrow_areas_progress[user_id]['drawn'] == False:
            sparrow_areas_progress[user_id]['drawn'] = True
        elif event == 'layer_metadata_recorded' and isinstance(details, dict) and 'sparrows' in str(details):
            if sparrow_areas_progress[user_id]['drawn']:
                sparrow_areas_progress[user_id]['metadata'] = True
                users[user_id]['sparrow_areas'] += 1
                sparrow_areas_progress[user_id] = {'drawn': False, 'metadata': False}

        # Model runs
        if event == 'run_model_start_success':
            if details.get('model') == 'human-life-saved':
                users[user_id]['human_model_starts'] += 1
            elif details.get('model') == 'sparrow-suitability':
                users[user_id]['sparrow_model_starts'] += 1

        if event == 'run_model_end_success':
            if details.get('model') == 'human-life-saved':
                users[user_id]['human_model_ends'] += 1
            elif details.get('model') == 'sparrow-suitability':
                users[user_id]['sparrow_model_ends'] += 1

        # Failed processes
        if event in ['run_model_end_failure', 'change_shape_invalid', 'submit_email_invalid']:
            if event == 'run_model_end_failure':
                model_type = details.get('model', 'unknown')
                users[user_id]['failed_processes'].add(f"Failed {model_type} model run")
            elif event == 'change_shape_invalid':
                users[user_id]['failed_processes'].add(
                    f"Invalid shape drawing: {details.get('reason', 'unknown reason')}")
            elif event == 'submit_email_invalid':
                users[user_id]['failed_processes'].add(
                    f"Invalid email submission: {details.get('error', 'unknown error')}")

    # Calculate patches both drawn and described
    for user_id in users:
        users[user_id]['patches_described'] = len(drawn_patches[user_id].intersection(described_patches[user_id]))

    # Convert to DataFrame
    results = []
    for user_id in all_guids:
        data = users.get(user_id, {
            'email_reported': False,
            'boundary_drawn': False,
            'features_metadata': False,
            'intro_completed': False,
            'skin_set': False,
            'patches_drawn': 0,
            'patches_described': 0,
            'sparrow_areas': 0,
            'human_model_starts': 0,
            'human_model_ends': 0,
            'sparrow_model_starts': 0,
            'sparrow_model_ends': 0,
            'failed_processes': set()
        })

        results.append({
            'user_id': user_id,
            'came_saw_left': 'yes' if user_id not in active_users else 'no',
            'email_reported': 'yes' if data['email_reported'] else 'no',
            'boundary_drawn': 'yes' if data['boundary_drawn'] else 'no',
            'features_metadata': 'yes' if data['features_metadata'] else 'no',
            'intro_completed': 'yes' if data['intro_completed'] else 'no',
            'skin_set': 'yes' if data['skin_set'] else 'no',
            'patches_drawn': data['patches_drawn'],
            'patches_described': data['patches_described'],
            'sparrow_areas': data['sparrow_areas'],
            'human_model_starts': data['human_model_starts'],
            'human_model_ends': data['human_model_ends'],
            'sparrow_model_starts': data['sparrow_model_starts'],
            'sparrow_model_ends': data['sparrow_model_ends'],
            'failed_processes': '; '.join(data['failed_processes']) if data['failed_processes'] else ''
        })

    # Create DataFrame and sort
    output_df = pd.DataFrame(results)
    output_df = output_df.sort_values(
        by=['came_saw_left', 'skin_set', 'intro_completed', 'boundary_drawn', 'email_reported', 'patches_drawn', 'failed_processes'],
        ascending=[True, False, False, False, False, False, False]
        # True for came_saw_left puts 'no' first, False for others puts desired values first
    )

    # Save to CSV
    output_df.to_csv(output_file, index=False)

    print(f"Analysis complete. Results saved to {output_file}")
    return output_df


if __name__ == "__main__":
    input_file = "../data/garden-logs_export_all_of_pilot.csv"
    output_file = "../results/garden_analysis_results_all_of_pilot.csv"
    results = analyze_garden_logs(input_file, output_file)