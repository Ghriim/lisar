import { ArrowDown, ArrowUp, Plus, Trash2 } from "lucide-react";
import { useState } from "react";
import type {
    Workout,
    WorkoutBlock,
    WorkoutExercise,
    WorkoutSet,
} from "../../api/types";
import {
    Alert,
    ConfirmDialog,
    EmptyState,
    IconButton,
    Modal,
    Row,
    SystemPanel,
} from "../../components";
import { ExerciseCard } from "./ExerciseCard";
import { ExerciseDetailsForm } from "./ExerciseDetailsForm";
import { MovementPicker } from "./MovementPicker";
import {
    useAddWorkoutBlock,
    useAddWorkoutExercise,
    useCompleteWorkoutSet,
    useDeleteWorkoutBlock,
    useDeleteWorkoutExercise,
    useDeleteWorkoutSet,
    usePreviousPerformances,
    useReorderWorkoutBlocks,
    useUncompleteWorkoutSet,
    useUpdateWorkoutExercise,
} from "./queries";
import { SetForm } from "./SetForm";
import type { RestTimer } from "./useRestTimer";
import { failureOf } from "./workoutFormat";

/** A superset takes six movements at most — the API's bound, said here so the picker stops there. */
const MAX_MOVEMENTS_PER_BLOCK = 6;

/** Which window is open over the card. Closed means there is none. */
type Panel =
    | { kind: "add-block" }
    | { kind: "add-exercise"; block: WorkoutBlock }
    | { kind: "details"; exercise: WorkoutExercise }
    | {
          kind: "set";
          exercise: WorkoutExercise;
          editing: WorkoutSet | null;
          previous: WorkoutSet | null;
      }
    | { kind: "delete-block"; block: WorkoutBlock }
    | { kind: "delete-exercise"; exercise: WorkoutExercise }
    | null;

/**
 * What a workout is made of: its blocks in order, their movements, the sets of each and what each
 * gave the last time — with everything that adds to, corrects or reorders them. The same card logs
 * the workout in progress and corrects a finished one the day it was finished; only ticking sets
 * is kept for the first, and ticking one starts the rest its movement plans. From the next day on
 * it is read only.
 */
export function WorkoutExercisesCard({
    workout,
    restTimer,
}: {
    workout: Workout;
    restTimer: RestTimer;
}) {
    const [panel, setPanel] = useState<Panel>(null);
    const close = () => setPanel(null);

    const previous = usePreviousPerformances(workout.id);
    const lastTimes = new Map(
        (previous.data ?? []).map((performance) => [
            performance.movementId,
            performance,
        ]),
    );

    const addBlock = useAddWorkoutBlock();
    const addExercise = useAddWorkoutExercise();
    const reorder = useReorderWorkoutBlocks();
    const removeBlock = useDeleteWorkoutBlock();
    const removeExercise = useDeleteWorkoutExercise();
    const removeSet = useDeleteWorkoutSet();
    const completeSet = useCompleteWorkoutSet();
    const uncompleteSet = useUncompleteWorkoutSet();
    const updateExercise = useUpdateWorkoutExercise();

    const actions = [
        reorder,
        removeBlock,
        removeExercise,
        removeSet,
        completeSet,
        uncompleteSet,
    ];
    const busy = actions.some((one) => one.isPending);
    const error = failureOf(actions.find((one) => one.error !== null)?.error);

    const move = (index: number, offset: -1 | 1) => {
        const ids = workout.blocks.map((block) => block.id);
        [ids[index], ids[index + offset]] = [ids[index + offset], ids[index]];
        reorder.mutate({ id: workout.id, blockIds: ids });
    };

    /** The rest starts on the tap, not on the answer: that is when the set was over. */
    const toggleSet = (exercise: WorkoutExercise, set: WorkoutSet) => {
        if (set.isComplete) {
            restTimer.cancel(set);
            uncompleteSet.mutate({ id: workout.id, setId: set.id });

            return;
        }

        restTimer.start(exercise, set);
        completeSet.mutate(
            { id: workout.id, setId: set.id },
            { onError: () => restTimer.cancel(set) },
        );
    };

    /** Logging a set opens on the one before it: in this workout, or else the last time. */
    const openNewSet = (exercise: WorkoutExercise) => {
        const before =
            exercise.sets.at(-1) ??
            lastTimes.get(exercise.movement.id)?.sets[0] ??
            null;
        setPanel({ kind: "set", exercise, editing: null, previous: before });
    };

    return (
        <>
            <SystemPanel
                title="Exercices"
                actions={
                    workout.isFrozen ? undefined : (
                        <IconButton
                            icon={Plus}
                            label="Ajouter un exercice"
                            variant="primary"
                            large
                            onClick={() => setPanel({ kind: "add-block" })}
                        />
                    )
                }
            >
                {workout.blocks.length === 0 ? (
                    <EmptyState>Aucun exercice pour l’instant.</EmptyState>
                ) : (
                    workout.blocks.map((block, index) => {
                        const isSuperset = block.exercises.length > 1;
                        const label = `Bloc ${index + 1}${isSuperset ? " · superset" : ""}`;

                        return (
                            <section
                                key={block.id}
                                className="list-group"
                                aria-label={label}
                            >
                                <div className="workout-block-head">
                                    <h2 className="list-group-heading">
                                        {label}
                                    </h2>
                                    {!workout.isFrozen && (
                                        <Row style={{ gap: 4 }}>
                                            <IconButton
                                                icon={ArrowUp}
                                                small
                                                label="Monter"
                                                subject={label}
                                                disabled={busy || index === 0}
                                                onClick={() => move(index, -1)}
                                            />
                                            <IconButton
                                                icon={ArrowDown}
                                                small
                                                label="Descendre"
                                                subject={label}
                                                disabled={
                                                    busy ||
                                                    index ===
                                                        workout.blocks.length -
                                                            1
                                                }
                                                onClick={() => move(index, 1)}
                                            />
                                            {block.exercises.length <
                                                MAX_MOVEMENTS_PER_BLOCK && (
                                                <IconButton
                                                    icon={Plus}
                                                    small
                                                    label="Ajouter au bloc"
                                                    subject={label}
                                                    onClick={() =>
                                                        setPanel({
                                                            kind: "add-exercise",
                                                            block,
                                                        })
                                                    }
                                                />
                                            )}
                                            <IconButton
                                                icon={Trash2}
                                                small
                                                variant="danger"
                                                label="Supprimer le bloc"
                                                subject={label}
                                                disabled={busy}
                                                onClick={() =>
                                                    setCountOf(
                                                        block.exercises,
                                                    ) === 0
                                                        ? removeBlock.mutate({
                                                              id: workout.id,
                                                              blockId: block.id,
                                                          })
                                                        : setPanel({
                                                              kind: "delete-block",
                                                              block,
                                                          })
                                                }
                                            />
                                        </Row>
                                    )}
                                </div>

                                {block.exercises.map((exercise) => (
                                    <ExerciseCard
                                        key={exercise.id}
                                        exercise={exercise}
                                        previous={lastTimes.get(
                                            exercise.movement.id,
                                        )}
                                        removable={isSuperset}
                                        inProgress={workout.isInProgress}
                                        frozen={workout.isFrozen}
                                        onToggleSet={(set) =>
                                            toggleSet(exercise, set)
                                        }
                                        busy={busy}
                                        onAddSet={() => openNewSet(exercise)}
                                        onEditSet={(set) =>
                                            setPanel({
                                                kind: "set",
                                                exercise,
                                                editing: set,
                                                previous: null,
                                            })
                                        }
                                        onDeleteSet={(set) =>
                                            removeSet.mutate({
                                                id: workout.id,
                                                setId: set.id,
                                            })
                                        }
                                        onEditDetails={() =>
                                            setPanel({
                                                kind: "details",
                                                exercise,
                                            })
                                        }
                                        onDelete={() =>
                                            exercise.sets.length === 0
                                                ? removeExercise.mutate({
                                                      id: workout.id,
                                                      exerciseId: exercise.id,
                                                  })
                                                : setPanel({
                                                      kind: "delete-exercise",
                                                      exercise,
                                                  })
                                        }
                                    />
                                ))}
                            </section>
                        );
                    })
                )}
                {error !== null && <Alert>{error}</Alert>}
            </SystemPanel>
            {panel?.kind === "add-block" && (
                <Modal title="Ajouter un exercice" tall onClose={close}>
                    <MovementPicker
                        max={MAX_MOVEMENTS_PER_BLOCK}
                        pending={addBlock.isPending}
                        failure={addBlock.error}
                        restFieldOf={(index) =>
                            `exercises[${index}].restInSeconds`
                        }
                        onCancel={close}
                        onSubmit={(exercises) =>
                            addBlock.mutate(
                                { id: workout.id, exercises },
                                { onSuccess: close },
                            )
                        }
                    />
                </Modal>
            )}

            {panel?.kind === "add-exercise" && (
                <Modal title="Ajouter au bloc" tall onClose={close}>
                    <MovementPicker
                        max={1}
                        pending={addExercise.isPending}
                        failure={addExercise.error}
                        restFieldOf={() => "restInSeconds"}
                        onCancel={close}
                        onSubmit={([exercise]) =>
                            addExercise.mutate(
                                {
                                    id: workout.id,
                                    blockId: panel.block.id,
                                    exercise,
                                },
                                { onSuccess: close },
                            )
                        }
                    />
                </Modal>
            )}

            {panel?.kind === "details" && (
                <Modal
                    title={`Modifier le mouvement · ${panel.exercise.movement.name}`}
                    onClose={close}
                >
                    <ExerciseDetailsForm
                        exercise={panel.exercise}
                        save={(details) =>
                            updateExercise.mutateAsync({
                                id: workout.id,
                                exerciseId: panel.exercise.id,
                                ...details,
                            })
                        }
                        pending={updateExercise.isPending}
                        failure={updateExercise.error}
                        onDone={close}
                    />
                </Modal>
            )}

            {panel?.kind === "set" && (
                <Modal
                    title={`${panel.editing === null ? "Nouvelle série" : "Modifier la série"} · ${panel.exercise.movement.name}`}
                    onClose={close}
                >
                    <SetForm
                        workoutId={workout.id}
                        exerciseId={panel.exercise.id}
                        movement={panel.exercise.movement}
                        editing={panel.editing}
                        previous={panel.previous}
                        onDone={close}
                    />
                </Modal>
            )}

            {panel?.kind === "delete-block" && (
                <ConfirmDialog
                    title="Supprimer le bloc"
                    question={`${panel.block.exercises.map((exercise) => exercise.movement.name).join(", ")} : ${seriesPhrase(setCountOf(panel.block.exercises))} C’est définitif.`}
                    confirmLabel="Supprimer"
                    onCancel={close}
                    onConfirm={() => {
                        const target = panel.block;
                        close();
                        removeBlock.mutate({
                            id: workout.id,
                            blockId: target.id,
                        });
                    }}
                />
            )}

            {panel?.kind === "delete-exercise" && (
                <ConfirmDialog
                    title="Supprimer le mouvement"
                    question={`${panel.exercise.movement.name} : ${seriesPhrase(panel.exercise.sets.length)} C’est définitif.`}
                    confirmLabel="Supprimer"
                    onCancel={close}
                    onConfirm={() => {
                        const target = panel.exercise;
                        close();
                        removeExercise.mutate({
                            id: workout.id,
                            exerciseId: target.id,
                        });
                    }}
                />
            )}
        </>
    );
}

function setCountOf(exercises: WorkoutExercise[]): number {
    return exercises.reduce(
        (total, exercise) => total + exercise.sets.length,
        0,
    );
}

function seriesPhrase(count: number): string {
    return count === 1
        ? "sa série sera supprimée."
        : `ses ${count} séries seront supprimées.`;
}
