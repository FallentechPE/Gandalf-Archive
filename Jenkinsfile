pipeline {
         agent any
         options {
             buildDiscarder(logRotator(artifactNumToKeepStr: '10'))
         }
         stages {
             stage ('BuildPMMP') {
                steps {
                    sh 'chmod +x scripts/build-pmmp.sh'
                    sh 'scripts/build-pmmp.sh'
                }
                post {
                  success {
                      archiveArtifacts artifacts: 'Gandalf.phar', fingerprint: true
                  }
                }
             }
         }
         post {
             always {
                 deleteDir()
                 discordSend(customAvatarUrl: "https://i.imgur.com/kEaewDN.png", webhookURL: "https://ptb.discord.com/api/webhooks/1277783602507284541/", description: "**Build:** ${env.BUILD_NUMBER}\n**Status:** Success\n\n**Changes:**\n${env.BUILD_URL}", footer: "Fallentech Build System", link: "${env.BUILD_URL}", successful: true, title: "Build Success: Gandalf", unstable: false, result: "SUCCESS")
             }
         }
     }