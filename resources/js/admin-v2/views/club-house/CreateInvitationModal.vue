<template>
    <div class="modal-card">
        <header class="modal-card-head">
            <p class="modal-card-title">Send invitation</p>
            <button class="delete" @click="$emit('close')" aria-label="close"></button>
        </header>

        <section class="modal-card-body">
            <form ref="inviteForm" @submit.prevent="submitForm">
                <b-field label="Email" message="Email address til den som du vil invitere">
                    <b-input
                        v-model="formData.email"
                        dusk="invitation-email-input"
                        type="email"
                        placeholder="daniel@gmail.com"
                        required>
                    </b-input>
                </b-field>

                <!-- Dropdown to select the role -->
                <b-field label="Rolle" message="Hvilken en rolle som skal tildeles denne person?">
                    <b-select v-model="formData.role" placeholder="Vælge en role" required>
                        <option :value="role.value" :key="role.value" v-for="role in roles">{{role.label}}</option>
                    </b-select>
                </b-field>
            </form>
        </section>

        <footer class="modal-card-foot">
            <b-button @click="$emit('close')">Cancel</b-button>
            <b-button type="is-info" dusk="send-invitation-button" :loading="isSubmitting" @click="handleSubmit">Send Invitation</b-button>
        </footer>
    </div>
</template>

<script>

import gql from "graphql-tag";
import {invitableRoles} from "@/views/club-house/invitable-roles.js"
import clubhouse from "@/../queries/clubhouse.gql"

export default {
    name: 'CreateInvitationModal',
    inject: ['clubhouseId', 'user'],
    data() {
        return {
            isSubmitting: false,
            formData: {
                email: '',
                role: null
            }
        };
    },
    computed: {
        roles() {
            return invitableRoles(this.user?.roles)
        }
    },
    created() {
        this.formData.role = this.roles.find(role => role.value === 'COACH')?.value ?? this.roles[0]?.value ?? null
    },
    methods: {
        handleSubmit() {
            const formElement = this.$refs.inviteForm;
            if (formElement.checkValidity()) {
                this.submitForm();
            } else {
                formElement.reportValidity(); // Ensures browser shows validation errors
            }
        },
        submitForm() {
            this.isSubmitting = true;

            this.$apollo.mutate(
                {
                    mutation: gql`
                        mutation invite($input: CreateInvitationInput!) {
                          invite(input: $input) {
                            inviteeEmail
                            role
                            status
                          }
                        }
                    `,
                    variables: {
                        input: {
                            email: this.formData.email,
                            role: this.formData.role
                        },
                    },
                    refetchQueries: [{
                        query: clubhouse,
                        variables: {
                            id: this.clubhouseId
                        }
                    }]
                })
                .then(({data}) => {
                    this.$buefy.snackbar.open(
                        {
                            duration: 6000,
                            type: 'is-success',
                            message: 'Invitationen er blevet sendt'
                        }
                    )
                    this.$emit('close');
                })
                .catch(({graphQLErrors}) => {
                    this.$buefy.snackbar.open(
                        {
                            duration: 6000,
                            type: 'is-danger',
                            message: 'Kunne ikke sende invitationen'
                        })
                })
                .finally(() => {
                    this.isSubmitting = false;
                })

        }
    }
};
</script>

<style scoped>
.modal-card {
    max-width: 100%;
}
</style>
