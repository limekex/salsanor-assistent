import { seasons } from '../season-catalog.js?v=0.10.6';

/** One renderer, two native stage layouts, ten independently clocked artboards.
 * The nested musicians in the scenery are hidden through its existing ViewModel.
 * Their exported world transforms place the manually sampled musicians exactly.
 * No Assistant state machine runs here: enabling a musician must not reset Play.
 */
export async function createScene(canvas, { members, assetUrl, signal }) {
    const { RuntimeLoader } = await import('../rive/runtime.js?v=2.55.1');
    RuntimeLoader.setWasmUrl(new URL('../rive/rive.wasm', import.meta.url).href);
    RuntimeLoader.setWasmFallbackUrl(new URL('../rive/rive_fallback.wasm', import.meta.url).href);
    signal.throwIfAborted();
    const response = await fetch(assetUrl, { signal });
    if (!response.ok) throw Error('Rive unavailable');
    const bytes = new Uint8Array(await response.arrayBuffer());
    const runtime = await RuntimeLoader.awaitInstance();
    signal.throwIfAborted();
    const file = await runtime.load(bytes, undefined, false);
    let renderer, scale, disposed = false;
    const rigs = new Map(), stages = new Map();
    function destroy() {
        if (disposed) return;
        disposed = true;
        renderer?.bindContext?.();
        for (const rig of rigs.values()) {
            for (const key of ['rest', 'idle', 'play', 'concert_rest', 'concert_groove', 'concert_concern']) rig[key]?.delete();
            rig.artboard.delete(); rig.vm?.unref();
        }
        for (const stage of stages.values()) {
            for (const animation of Object.values(stage.animations)) animation.delete();
            stage.artboard.delete(); stage.vm.unref();
        }
        rigs.clear(); stages.clear(); scale?.delete(); file.delete(); renderer?.delete();
    }
    try {
        signal.throwIfAborted();
        renderer = runtime.makeRenderer(canvas, true);
        scale = new runtime.Mat2D();
        for (const name of ['Orchestra_Wide', 'Orchestra_Portrait']) {
            const artboard = file.artboardByName(name);
            if (!artboard) throw Error('Stage missing');
            const vm = file.defaultArtboardViewModel(artboard).defaultInstance();
            const stage = { artboard, vm, placements: new Map(), animations: {} }; stages.set(name, stage);
            for (const timeline of ['Stage_Idle', 'Speaker_Rest', 'Speaker_Rumble']) {
                const animation = artboard.animationByName(timeline);
                if (!animation) throw Error('Stage animation missing');
                stage.animations[timeline] = new runtime.LinearAnimationInstance(animation, artboard);
            }
            for (const member of members) {
                vm.number('opacity' + member.id).value = 0;
                vm.number('muteIcon' + member.id).value = 0;
            }
            artboard.bindViewModelInstance(vm); artboard.advance(0);
            for (const member of members) {
                const node = artboard.node(member.id);
                if (!node) throw Error('Exported placement missing');
                stages.get(name).placements.set(member.id, node);
            }
        }
        for (const member of members) {
            const artboard = file.artboardByName(member.artboard);
            if (!artboard) throw Error('Musician missing');
            const vm = file.defaultArtboardViewModel(artboard).defaultInstance();
            const rig = { artboard, vm }; rigs.set(member.id, rig);
            vm.boolean('concertMode').value = true;
            vm.boolean('playing').value = false;
            artboard.bindViewModelInstance(vm);
            for (const name of ['Rest', 'Idle', 'Play', 'Concert_Rest', 'Concert_Groove', 'Concert_Concern']) {
                const animation = artboard.animationByName(name);
                if (!animation) throw Error('Timeline missing');
                rig[name.toLowerCase()] = new runtime.LinearAnimationInstance(animation, artboard);
            }
        }
    } catch (error) { destroy(); throw error; }
    const apply = (animation, time, mix = 1) => { animation.time = 0; animation.advance(time); animation.apply(mix); };
    return {
        rigs, stages, runtime, destroy,
        setSeason(season) {
            for (const rig of rigs.values()) for (const [key, value] of Object.entries(seasons)) rig.vm.number(value.property).value = key === season ? 100 : 0;
        },
        draw(board, layout, states, playing, elapsed, motion, concertPhase = 0, audible = false) {
            if (disposed) return;
            const stage = stages.get(board);
            stage.vm.number('transportOpacity').value = 0;
            stage.vm.number('playIconOpacity').value = 0;
            stage.vm.number('stopIconOpacity').value = 0;
            for (const [id, state] of states) stage.vm.number('muteIcon' + id).value = 0;
            apply(stage.animations.Stage_Idle, motion ? elapsed % 48 : 0);
            apply(stage.animations.Speaker_Rest, 0);
            if (motion && audible) apply(stage.animations.Speaker_Rumble, concertPhase);
            stage.artboard.advance(0);
            renderer.clear(); renderer.save();
            scale.xx = canvas.width / layout.width; scale.yy = canvas.height / layout.height;
            scale.xy = scale.yx = scale.tx = scale.ty = 0;
            renderer.transform(scale); stage.artboard.draw(renderer);
            // Native draw order follows the rows of each adaptive composition.
            for (const id of Object.keys(layout.members)) {
                const rig = rigs.get(id), state = states.get(id);
                // Reset only expression channels before the original performance layers.
                apply(rig.concert_concern, 0);
                apply(rig.rest, 0); apply(rig.idle, motion ? elapsed % 12 : 0);
                if (motion && state.mix > 0) apply(rig.play, state.phase, state.mix);
                apply(rig.concert_rest, 0);
                if (motion && state.grooveMix > 0) apply(rig.concert_groove, state.groovePhase, state.grooveMix);
                if (motion && state.concern > 0) apply(rig.concert_concern, 1, state.concern);
                rig.vm.number('lookX').value = motion ? state.lookX || 0 : 0;
                rig.vm.number('lookY').value = motion ? state.lookY || 0 : 0;
                rig.artboard.advance(0);
                renderer.save(); renderer.transform(stage.placements.get(id).worldTransform());
                rig.artboard.draw(renderer); renderer.restore();
            }
            renderer.restore(); renderer.flush();
        },
    };
}
