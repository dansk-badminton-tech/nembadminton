<template>
    <card-component
        dusk="invitation-page"
        title="Tilmeld klub"
        icon="lock"
    >
        <template v-slot:default>
            <div>
                <b-message
                    v-if="!me && !isExpired"
                    title="Opret bruger"
                    type="is-info"
                    aria-close-label="Close message">
                    Du skal oprette dig som bruger først, før du kan acceptere invitationen.
                </b-message>
                <b-message
                    v-if="isExpired"
                    dusk="invitation-expired"
                    title="Invitationen er udløbet"
                    type="is-warning"
                    :closable="false">
                    Bed den som inviterede dig om at sende en ny invitation.
                </b-message>
                <h2 class="subtitle">Invitation</h2>
                <div class="content">
                    <p>
                        Invitation til: {{ invitation?.clubhouse?.name }}
                    </p>
                    <p>
                        Rolle: {{ invitation?.role }}
                    </p>
                    <p>
                        Status: {{ invitation?.status }}
                    </p>
                    <p>
                        Udløber: {{ invitation?.expiresAt }}
                    </p>
                    <p>
                        Accepteret: {{ invitation?.acceptedAt }}
                    </p>
                    <p>
                        Inviteret af: {{ invitation?.inviter?.name }} ({{ invitation?.inviter?.email }})
                    </p>
                </div>
            </div>
        </template>
        <template v-slot:footer>
            <footer class="card-footer">
                <a v-if="!isLoggedIn && !isExpired" dusk="sign-up-link" class="card-footer-item" @click="goToSignUp">Opret bruger</a>
                <a v-if="isLoggedIn && !isInvitationPending" dusk="continue-link" class="card-footer-item" @click="goToDashboard">Videre</a>
                <a v-if="isLoggedIn && isInvitationPending" dusk="decline-button" class="card-footer-item" @click="declineInvitation">Afvis</a>
                <a v-if="isLoggedIn && isInvitationPending" dusk="accept-button" class="card-footer-item" @click="acceptInvitation">Accepter</a>
            </footer>
        </template>
    </card-component>
</template>

<script>
import gql from "graphql-tag"
import CardComponent from "../../components/CardComponent.vue";
import {roles, extractErrorMessages} from "@/helpers";
import ME from "../../../queries/me.gql";
import {emit as emitAppEvent} from '@/store/events'

export default {
    name: "UserInvitation",
    components: {CardComponent},
    props: {
        token: String
    },
    data() {
        return {
            name: null,
            email: null,
            role: null,
            password: null,
            password_confirmation: null,
            loading: false,
            accepted: false
        }
    },
    computed: {
        isLoggedIn(){
            // A guest's `me` query resolves to null, not undefined
            return !!this.me
        },
        isInvitationPending(){
            return this.invitation?.status.toLowerCase() === 'pending' && !this.isExpired
        },
        isExpired(){
            return this.invitation?.status.toLowerCase() === 'pending' && this.invitation?.expired === true
        }
    },
    apollo: {
        me: {
            query: ME,
        },
        invitation: {
            query: gql`
                query invitation($token: ID!){
                    invitation(token: $token){
                        id
                        role
                        status
                        expiresAt
                        expired
                        acceptedAt
                        inviter {
                            name
                            email
                        }
                        clubhouse {
                            id
                            name
                        }
                    }
                }
            `,
            variables(){
                return {
                    token: this.token
                }
            }
        }
    },
    methods: {
        goToSignUp(){
            this.$router.push({name: 'sign-up', query: {invitationToken: this.token}})
        },
        goToDashboard(){
            this.$router.push({name: 'home', params: {clubhouseId: this.invitation.clubhouse.id}})
        },
        declineInvitation() {
            this.$apollo.mutate(
                {
                    mutation: gql`
                        mutation declineInvitation($token: ID!){
                            declineInvitation(token: $token){
                                id
                                role
                                status
                                expiresAt
                                acceptedAt
                            }
                        }
                    `,
                    variables: {
                        token: this.token
                    }
                })
                .then(res => {
                    emitAppEvent('loggedIn')
                    this.$apollo.queries.invitation.refresh()
                })
                .catch(err => {
                    this.$buefy.snackbar.open(
                        {
                            duration: 6000,
                            type: 'is-danger',
                            message: `Kunne ikke afvise invitationen.`
                        })

                })
        },
        acceptInvitation() {
            this.$apollo.mutate(
                {
                    mutation: gql`
                        mutation acceptInvitation($token: ID!){
                            acceptInvitation(token: $token){
                                id
                                role
                                status
                                expiresAt
                                acceptedAt
                            }
                        }
                    `,
                    variables: {
                        token: this.token
                    },
                })
                .then(res => {
                    this.$router.push({name: 'home', params: {clubhouseId: this.invitation.clubhouse.id}})
                })
                .catch(({graphQLErrors}) => {
                    // The server says why, e.g. when the invitation was sent to another email
                    const reasons = extractErrorMessages(graphQLErrors).join(' ')
                    this.$buefy.snackbar.open(
                        {
                            duration: 6000,
                            type: 'is-danger',
                            message: `Kunne ikke acceptere invitationen. ${reasons}`.trim()
                        })

                })
        }
    }
}
</script>

<style scoped>

</style>
