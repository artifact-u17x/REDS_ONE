<script>
    import { onMount } from 'svelte';
    import ClipperLib from 'js-clipper';

    function performClipping() {
        
        var paths = [[{X:30.4,Y:30.98},{X:130,Y:30},{X:130,Y:130},{X:30,Y:130}],
                 [{X:60,Y:60},{X:60,Y:100},{X:100,Y:100},{X:100,Y:60}]];
        var scale = 1; //100;
        ClipperLib.JS.ScaleUpPaths(paths, scale);

        // Possibly ClipperLib.Clipper.SimplifyPolygons() here
        // Possibly ClipperLib.Clipper.CleanPolygons() here
        var co = new ClipperLib.ClipperOffset(2, 0.25);

        // ClipperLib.EndType = {etOpenSquare: 0, etOpenRound: 1, etOpenButt: 2, etClosedPolygon: 3, etClosedLine : 4 };
        co.AddPaths(paths, ClipperLib.JoinType.jtRound, ClipperLib.EndType.etClosedPolygon);
        var offsetted_paths = new ClipperLib.Paths();
        co.Execute(offsetted_paths, -10 * scale);
        console.log(JSON.stringify(offsetted_paths));
    }

    onMount(() => {
        // performClipping();
    });
</script>

<button on:click={performClipping} class="border border-width-1 m-2 p-1 rounded-lg">Perform Clipping</button>
